<?php

namespace App\Services\Compliance\Operations;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\OperationalCase;
use App\Models\OperationalRevision;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OperationWorkflow
{
    public const ASSIGNMENT = ['owner_user_id', 'owner_name', 'authority_user_id', 'authority_name', 'authority_role', 'authority_basis'];

    public function __construct(private RegisterGuard $guard, private OperationFields $fields, private TaskCalendar $calendar, private ComplianceAccess $access) {}

    public function create(ClientModule $module, ClientUser $actor, string $kind, array $input): OperationalCase
    {
        return DB::transaction(function () use ($module, $actor, $kind, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            abort_unless(isset(OperationFields::KINDS[$kind]), 404);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $data = $this->fields->validate($module, null, $kind, 'request', $input, false);
            $hash = $this->guard->hash(['kind' => $kind, 'fields' => $data, 'sources' => $this->guard->sources($module)]);
            $existing = OperationalCase::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'This creation key was already used for different content. Reload.');

                return $existing;
            }
            $case = OperationalCase::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'kind' => $kind, 'title' => $data['title'], 'request_key' => $meta['request_key'], 'request_hash' => $hash, ...$this->fields->assignment($module, $data), 'timezone' => $data['timezone'], 'due_date' => $data['due_date']]);
            $this->revision($module, $actor, $case, 'request', $data, $meta['reason']);
            $this->guard->event($module, $actor, 'operational_case', $case->id, 'created', $meta['reason'], $this->state($case));

            return $case->fresh();
        });
    }

    private function revision(ClientModule $module, ClientUser $actor, OperationalCase $case, string $phase, array $fields, string $reason): OperationalRevision
    {
        $sources = $this->guard->sources($module);
        $riskId = $phase === 'request' ? ($fields['risk_id'] ?? null) : $case->approvedRequest?->risk_id;
        $risk = $riskId ? $this->guard->approved($module, (int) $riskId, 'risks') : null;
        $data = ['fields' => $fields, 'sources' => $sources, 'request_id' => $case->approved_request_id, 'request_hash' => $case->approvedRequest?->content_hash, 'assignment' => $case->only(self::ASSIGNMENT), 'risk' => $risk ? ['id' => $risk->id, 'revision_id' => $risk->approved_revision_id, 'hash' => $risk->approvedRevision->content_hash] : null];
        OperationFields::limit($data);
        $revision = $case->revisions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'number' => $case->revisions()->max('number') + 1, 'phase' => $phase, 'data' => $data, 'content_hash' => $this->guard->hash($data), ...$sources, 'risk_id' => $risk?->id, 'risk_revision_id' => $risk?->approved_revision_id, 'risk_hash' => $risk?->approvedRevision->content_hash, 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'reason' => $reason]);
        $case->fill(['latest_revision_id' => $revision->id, 'version' => $case->version + 1])->save();
        $case->unsetRelation('latestRevision');

        return $revision;
    }

    public function action(ClientModule $module, ClientUser $actor, OperationalCase $original, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $original, $action, $input) {
            $mode = match ($action) {
                'save_result', 'submit' => 'decision', 'save_request' => 'edit', default => 'approve'
            };
            [$module, $actor] = $this->guard->lock($module, $actor, $mode);
            $case = OperationalCase::whereKey($original->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['case_id' => ['required', 'integer'], 'version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'phase' => ['required', 'in:request,result'], 'approved_request_id' => ['nullable', 'integer'], 'reason' => ['required', 'string', 'max:2000'], 'confirm' => ['accepted']])->validate();
            $latest = $case->latestRevision;
            abort_unless((int) $meta['case_id'] === $case->id && (int) $meta['version'] === $case->version && (int) $meta['revision_id'] === $latest->id && $meta['phase'] === $latest->phase && (int) ($meta['approved_request_id'] ?? 0) === (int) $case->approved_request_id && hash_equals($latest->content_hash, $meta['content_hash']) && hash_equals($latest->content_hash, $this->guard->hash($latest->data)), 409, 'This form belongs to different or changed operating content. Reload the intended record.');
            $before = $this->state($case);
            $task = ComplianceTask::where('operational_case_id', $case->id)->lockForUpdate()->first();
            if (in_array($action, ['save_request', 'save_result'], true)) {
                $phase = $action === 'save_request' ? 'request' : 'result';
                abort_unless($case->status === ($phase === 'request' ? 'open' : 'active'), 409);
                if ($phase === 'request') {
                    abort_if((bool) $case->approved_request_id, 409);
                } else {
                    abort_unless($case->owner_user_id === $actor->id, 403, 'Only the assigned operating owner may record actual results.');
                }
                $values = $this->fields->validate($module, $case, $case->kind, $phase, $input, false);
                if ($phase === 'request') {
                    $case->fill([...$this->fields->assignment($module, $values), 'title' => $values['title'], 'due_date' => $values['due_date'], 'timezone' => $values['timezone']]);
                }
                $this->revision($module, $actor, $case, $phase, $values, $meta['reason']);
            } elseif ($action === 'submit') {
                $request = $latest->phase === 'request';
                abort_unless($case->status === ($request ? 'open' : 'active'), 409);
                if ($request) {
                    abort_unless(! $case->approved_request_id && $this->access->canEdit($module, $actor), 403);
                } else {
                    abort_unless($actor->id === $case->owner_user_id, 403);
                }
                $this->complete($module, $case, $latest);
                $case->status = $request ? 'in_review' : 'result_review';
                if (! $request && $task) {
                    $task->status = 'in_review';
                }
            } elseif ($action === 'approve') {
                abort_unless(in_array($case->status, ['in_review', 'result_review'], true), 409);
                $authority = $this->fields->authority($module, $case->authority_user_id);
                abort_unless($actor->id === $authority->id, 403, 'Only the named business/risk authority can approve this content.');
                Validator::make($input, ['confirm_authority' => ['accepted'], 'decision_basis' => ['required', 'string', 'max:8000']])->validate();
                $values = $this->complete($module, $case, $latest);
                if ($case->status === 'in_review') {
                    abort_unless($latest->phase === 'request' && ! $case->approved_request_id, 409);
                    $due = $case->kind === 'exceptions' ? $values['expires_on'] : $case->due_date->toDateString();
                    $case->fill(['status' => 'active', 'approved_request_id' => $latest->id, 'due_date' => $due, 'expires_at' => $case->kind === 'exceptions' ? $this->calendar->cutoff($due, $case->timezone) : null]);
                    $task = ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'operational_case_id' => $case->id, 'title' => mb_substr('Operating result review: '.$case->title, 0, 255), 'instructions' => 'Record and review the actual '.OperationFields::KINDS[$case->kind].' result through its source workflow. Approval of the request is separate from actual closure.', 'owner_user_id' => $case->owner_user_id, 'owner_name' => $case->owner_name, 'due_date' => $due, 'due_at' => $this->calendar->cutoff($due, $case->timezone), 'timezone' => $case->timezone, 'remind_days_before' => 7, 'origin' => ['kind' => 'operational_case', 'case_kind' => $case->kind, 'case_id' => $case->id, 'request_id' => $latest->id, 'request_hash' => $latest->content_hash]]);
                } else {
                    abort_unless($latest->phase === 'result' && $task, 409);
                    if (filled($values['followup_action'] ?? null)) {
                        $this->followup($module, $actor, $case, $latest, $values);
                    }
                    $case->fill(['status' => 'closed', 'closed_revision_id' => $latest->id]);
                    $task->fill(['status' => 'completed', 'completed_at' => now()]);
                }
            } elseif ($action === 'return') {
                abort_unless(in_array($case->status, ['in_review', 'result_review'], true), 409);
                $case->status = $case->status === 'in_review' ? 'open' : 'active';
                if ($task) {
                    $task->status = 'open';
                }
            } elseif ($action === 'reassign') {
                abort_unless(in_array($case->status, ['open', 'active'], true), 409, 'Return pending content before reassigning.');
                if (! $case->approved_request_id) {
                    abort_unless($this->fields->sourceMatches($module, $latest), 409, 'The request source changed. Explicitly save and review a new request revision before reassignment.');
                }
                $assignment = $this->fields->assignment($module, $input);
                $case->fill($assignment);
                if ($task) {
                    $task->fill(['owner_user_id' => $case->owner_user_id, 'owner_name' => $case->owner_name]);
                }
                if (! $case->approved_request_id) {
                    $values = [...$latest->data['fields'], ...array_intersect_key($assignment, array_flip(['owner_user_id', 'authority_user_id', 'authority_role', 'authority_basis']))];
                    $this->revision($module, $actor, $case, 'request', $values, $meta['reason']);
                }
            } elseif ($action === 'reopen') {
                abort_unless($case->status === 'closed' && $task, 409);
                $case->status = 'active';
                $task->fill(['status' => 'open', 'completed_at' => null]);
            } elseif ($action === 'withdraw') {
                abort_unless(in_array($case->status, ['active', 'result_review', 'closed'], true), 409);
                $case->status = 'withdrawn';
                if ($task && $task->status !== 'completed') {
                    $task->status = 'superseded';
                }
            } elseif ($action === 'cancel') {
                abort_unless(! $case->approved_request_id && in_array($case->status, ['open', 'in_review'], true), 409, 'Only an unapproved request can be cancelled with history.');
                $case->status = 'cancelled';
            } else {
                abort(404);
            }
            $case->version++;
            $case->save();
            if ($task && ! array_key_exists('status', $task->getAttributes())) {
                $task->refresh();
            }
            if ($task) {
                $task->version++;
                $task->save();
            }
            $case->refresh();
            $after = $this->state($case);
            if (! in_array($action, ['save_request', 'save_result'], true)) {
                $decision = ['revision_id' => $case->latest_revision_id, 'revision_hash' => $case->latestRevision->content_hash, 'reason' => $meta['reason'], 'decision_basis' => $action === 'approve' ? $input['decision_basis'] : null, 'assignment' => $case->only(self::ASSIGNMENT), 'before' => $before, 'after' => $after];
                $case->decisions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'revision_id' => $case->latest_revision_id, 'action' => $action, 'data' => $decision, 'content_hash' => $this->guard->hash($decision), 'actor_id' => $actor->id, 'actor_name' => $actor->name]);
            }
            $this->guard->event($module, $actor, 'operational_case', $case->id, $action, $meta['reason'], ['before' => $before, 'after' => $after]);
            if ($task) {
                $this->guard->event($module, $actor, 'task', $task->id, 'operating_'.$action, $meta['reason'], ['case_id' => $case->id, 'status' => $task->status, 'version' => $task->version]);
            }
        });
    }

    private function complete(ClientModule $module, OperationalCase $case, OperationalRevision $revision): array
    {
        abort_unless($this->fields->sourceMatches($module, $revision), 409, 'Approved company/scope or linked risk changed. Save a new revision against current sources before submission or approval.');
        abort_unless($revision->data['assignment'] === $case->only(self::ASSIGNMENT), 409, 'Assignment or mandate changed. Save a new revision before submitting.');
        $this->guard->user($module, $case->owner_user_id);
        $this->fields->authority($module, $case->authority_user_id);
        if ($revision->phase === 'result') {
            abort_if($case->decisions()->where('revision_id', $revision->id)->where('action', 'approve')->exists(), 409, 'Save a new actual revision for reopened work; a previous approved result cannot be approved again.');
            abort_unless($revision->data['request_id'] === $case->approved_request_id && hash_equals($revision->data['request_hash'], $case->approvedRequest->content_hash) && hash_equals($case->approvedRequest->content_hash, $this->guard->hash($case->approvedRequest->data)), 409, 'The exact approved request changed.');
        }

        return $this->fields->validate($module, $case, $case->kind, $revision->phase, $revision->data['fields'], true);
    }

    private function followup(ClientModule $module, ClientUser $actor, OperationalCase $case, OperationalRevision $revision, array $values): void
    {
        $owner = $this->guard->user($module, $values['followup_owner_user_id']);
        $task = ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'operational_revision_id' => $revision->id, 'title' => mb_substr('Operating follow-up: '.$case->title, 0, 255), 'instructions' => $values['followup_action'], 'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $values['followup_due_date'], 'due_at' => $this->calendar->cutoff($values['followup_due_date'], $case->timezone), 'timezone' => $case->timezone, 'remind_days_before' => 7, 'origin' => ['kind' => 'operational_followup', 'case_kind' => $case->kind, 'case_id' => $case->id, 'revision_id' => $revision->id, 'revision_hash' => $revision->content_hash]]);
        $this->guard->event($module, $actor, 'task', $task->id, 'issued', 'Issued from the exact reviewed actual operating result.', ['case_id' => $case->id, 'revision_id' => $revision->id]);
    }

    private function state(OperationalCase $case): array
    {
        return $case->only(['id', 'kind', 'status', 'version', 'latest_revision_id', 'approved_request_id', 'closed_revision_id', 'owner_user_id', 'authority_user_id']);
    }
}
