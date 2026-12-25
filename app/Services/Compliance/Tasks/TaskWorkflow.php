<?php

namespace App\Services\Compliance\Tasks;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\EvidenceRevision;
use App\Models\TaskSchedule;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar, private ComplianceAccess $access) {}

    public function saveSchedule(ClientModule $module, ClientUser $actor, array $input, ?TaskSchedule $schedule = null): TaskSchedule
    {
        return DB::transaction(function () use ($module, $actor, $input, $schedule) {
            [$module,$actor] = $this->guard->lock($module, $actor);
            $rules = ['title' => ['required', 'string', 'max:255'], 'instructions' => ['required', 'string', 'max:5000'], 'owner_user_id' => ['required', 'integer'], 'remind_days_before' => ['required', 'integer', 'min:0', 'max:90']];
            if ($schedule) {
                $rules += ['version' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:2000'], 'cadence' => ['prohibited'], 'interval' => ['prohibited'], 'anchor_date' => ['prohibited'], 'timezone' => ['prohibited']];
            } else {
                $rules += ['request_key' => ['required', 'uuid'], 'change_reason' => ['required', 'string', 'max:2000'], 'cadence' => ['required', 'in:once,days,weeks,months,years'], 'interval' => ['required', 'integer', 'min:1', 'max:365'], 'anchor_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'], 'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())]];
            }
            $data = Validator::make($input, $rules)->validate();
            if (! $schedule && $data['cadence'] === 'once' && (int) $data['interval'] !== 1) {
                throw ValidationException::withMessages(['interval' => 'Use interval 1 for a one-time activity.']);
            }
            $owner = $this->guard->user($module, (int) $data['owner_user_id']);
            $values = Arr::only($data, ['title', 'instructions', 'owner_user_id', 'remind_days_before']);
            $values['owner_user_id'] = $owner->id;
            $values['owner_name'] = $owner->name;
            $values['remind_days_before'] = (int) $values['remind_days_before'];
            if (! $schedule) {
                $this->guard->sources($module);
                $this->calendar->cutoff($data['anchor_date'], $data['timezone']);
                $values += [...Arr::only($data, ['cadence', 'anchor_date', 'timezone']), 'interval' => (int) $data['interval']];
                $hash = $this->guard->hash($values);
                $existing = TaskSchedule::where('client_module_id', $module->id)->where('request_key', $data['request_key'])->first();
                if ($existing) {
                    abort_unless(hash_equals($existing->request_hash, $hash), 409, 'Schedule request key already used. Reload before creating another.');

                    return $existing;
                }
                $schedule = TaskSchedule::create([...$values, 'client_id' => $module->client_id, 'client_module_id' => $module->id, 'request_key' => $data['request_key'], 'request_hash' => $hash]);
            } else {
                $schedule = TaskSchedule::whereKey($schedule->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
                abort_unless($schedule->version === (int) $data['version'], 409, 'Schedule changed. Reload.');
                $schedule->fill($values);
            }
            $this->revision($module, $actor, $schedule, $data['reason'] ?? $data['change_reason']);
            app(TaskRunner::class)->materialise($module, $schedule);

            return $schedule->fresh();
        });
    }

    private function revision(ClientModule $module, ClientUser $actor, TaskSchedule $schedule, string $reason): void
    {
        $data = $schedule->only(['title', 'instructions', 'owner_user_id', 'owner_name', 'cadence', 'interval', 'timezone', 'remind_days_before', 'status']);
        $data['anchor_date'] = $schedule->anchor_date->toDateString();
        $revision = $schedule->revisions()->create(['number' => $schedule->version + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'reason' => $reason, 'actor_id' => $actor->id, 'actor_name' => $actor->name]);
        $schedule->fill(['version' => $schedule->version + 1, 'current_revision_id' => $revision->id])->save();
        $this->guard->event($module, $actor, 'task_schedule', $schedule->id, 'saved', $reason, ['revision_id' => $revision->id, 'data' => $data]);
    }

    public function scheduleAction(ClientModule $module, ClientUser $actor, TaskSchedule $schedule, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $schedule, $action, $input) {
            [$module,$actor] = $this->guard->lock($module, $actor);
            $data = Validator::make($input, ['version' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:2000'], 'confirm' => ['accepted']])->validate();
            $schedule = TaskSchedule::whereKey($schedule->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            abort_unless($schedule->version === (int) $data['version'], 409, 'Schedule changed. Reload.');
            $schedule->status = $action === 'pause' ? 'paused' : 'active';
            $this->revision($module, $actor, $schedule, $data['reason']);
            if ($action === 'resume') {
                app(TaskRunner::class)->materialise($module, $schedule);
            }
        });
    }

    public function action(ClientModule $module, ClientUser $actor, ComplianceTask $task, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $task, $action, $input) {
            $mode = in_array($action, ['approve', 'return', 'reopen'], true) ? 'approve' : ($action === 'submit' ? 'decision' : 'edit');
            [$module,$actor] = $this->guard->lock($module, $actor, $mode);
            $task = ComplianceTask::whereKey($task->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $data = Validator::make($input, ['version' => ['required', 'integer'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:5000']])->validate();
            abort_unless($task->version === (int) $data['version'], 409, 'Task changed. Reload and review the current record.');
            abort_if((bool) $task->evidence_revision_id, 409, 'Review the evidence through its own approval workflow. Derived review tasks cannot be completed, cancelled or rescheduled separately.');
            abort_if((bool) $task->objective_period_id, 409, 'Review the objective measurement through its source workflow. Ordinary task actions cannot replace a reviewed result.');
            abort_if((bool) $task->supplier_review_period_id, 409, 'Record and review the actual supplier assessment through its source workflow. Ordinary task completion cannot substitute for supplier review.');
            abort_if((bool) $task->access_review_period_id, 409, 'Prepare and approve the actual access review through its source workflow. Ordinary task completion cannot replace assignment decisions.');
            abort_if((bool) $task->learning_period_id, 409, 'Record actual learning assessment and required acknowledgement through the source workflow. Ordinary task completion cannot substitute.');
            abort_if((bool) $task->operational_case_id, 409, 'Review actual incident/change/exception results through the operating record. Ordinary task actions cannot replace source approval.');
            $before = $task->toArray();
            if ($action === 'submit') {
                abort_unless($task->owner_user_id === $actor->id, 403, 'Only the assigned owner can submit this activity. Reassignment requires a separate recorded decision.');
                abort_unless($task->status === 'open', 409);
                $submission = Validator::make($input, ['result' => ['required', 'string', 'max:5000'], 'performed_on' => ['required', 'date_format:Y-m-d'], 'evidence_reference' => ['required', 'string', 'max:5000'], 'evidence_revision_id' => ['nullable', 'integer', 'min:1']])->validate();
                if ($submission['performed_on'] > now($task->timezone)->toDateString()) {
                    throw ValidationException::withMessages(['performed_on' => 'Performed date cannot be in the future in this task timezone.']);
                }
                if (isset($submission['evidence_revision_id'])) {
                    $this->proof($module, (int) $submission['evidence_revision_id']);
                }
                $submission['submitted_by'] = $actor->id;
                $submission['submitted_by_name'] = $actor->name;
                $submission['submitted_at'] = now()->utc()->toIso8601String();
                $task->fill(['submission' => $submission, 'submission_hash' => $this->guard->hash($submission), 'status' => 'in_review']);
            } elseif (in_array($action, ['approve', 'return'], true)) {
                abort_unless($task->status === 'in_review' && is_string($input['submission_hash'] ?? null) && hash_equals($task->submission_hash, $input['submission_hash']), 409, 'Review the exact submitted completion.');
                if ($action === 'approve') {
                    $this->guard->user($module, $task->owner_user_id);
                    if (isset($task->submission['evidence_revision_id'])) {
                        $this->proof($module, (int) $task->submission['evidence_revision_id']);
                    }
                    $task->fill(['status' => 'completed', 'completed_at' => now()->utc()]);
                } else {
                    $task->status = 'open';
                }
            } elseif ($action === 'reschedule') {
                abort_unless($task->status === 'open', 409, 'Return or reopen the task before changing its assignment or due date.');
                $changed = Validator::make($input, ['owner_user_id' => ['required', 'integer'], 'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31']])->validate();
                $owner = $this->guard->user($module, (int) $changed['owner_user_id']);
                $task->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $changed['due_date'], 'due_at' => $this->calendar->cutoff($changed['due_date'], $task->timezone)]);
            } elseif ($action === 'cancel') {
                abort_unless($task->status === 'open', 409);
                $task->status = 'cancelled';
            } elseif ($action === 'reopen') {
                abort_unless(in_array($task->status, ['completed', 'cancelled'], true), 409);
                $task->fill(['status' => 'open', 'completed_at' => null, 'submission' => null, 'submission_hash' => null]);
            } else {
                abort(404);
            }
            $task->version++;
            $task->save();
            $this->guard->event($module, $actor, 'task', $task->id, $action, $data['reason'], ['before' => $before, 'after' => $task->toArray()]);
        });
    }

    private function proof(ClientModule $module, int $id): void
    {
        $revision = EvidenceRevision::whereKey($id)->with('item', 'artifact')->first();
        abort_unless($revision && $revision->item->client_module_id === $module->id && $revision->item->approved_revision_id === $revision->id && app(EvidenceWorkflow::class)->current($module, $revision), 409, 'Supporting evidence must be the current approved, available release in this programme.');
    }
}
