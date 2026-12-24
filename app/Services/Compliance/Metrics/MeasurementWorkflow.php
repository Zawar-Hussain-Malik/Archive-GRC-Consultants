<?php

namespace App\Services\Compliance\Metrics;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\EvidenceRevision;
use App\Models\ObjectiveMeasurement;
use App\Models\ObjectivePeriod;
use App\Models\PerformanceObjective;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MeasurementWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    public function action(ClientModule $module, ClientUser $actor, PerformanceObjective $objective, ObjectivePeriod $period, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $objective, $period, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, match ($action) {
                'submit' => 'decision', 'reassign' => 'edit', default => 'approve'
            });
            $objective = PerformanceObjective::whereKey($objective->id)->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail();
            $period = ObjectivePeriod::whereKey($period->id)->where('objective_id', $objective->id)->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'measurement_id' => ['nullable', 'integer', 'min:1'], 'content_hash' => ['nullable', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $latest = $period->latestMeasurement;
            abort_unless($period->version === (int) $meta['version'] && ($period->latest_measurement_id ?? 0) === (int) ($meta['measurement_id'] ?? 0) && hash_equals($latest?->content_hash ?? '', $meta['content_hash'] ?? ''), 409, 'Measurement changed. Reload the exact saved submission.');
            $task = ComplianceTask::where('objective_period_id', $period->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $before = $period->toArray();
            if ($action === 'submit') {
                abort_unless($period->status === 'open', 409);
                abort_unless($actor->id === $period->owner_user_id, 403, 'Only the named measurement owner may submit actual results.');
                $this->definition($objective, $period);
                $data = $this->result($module, $objective, $input);
                $measurement = ObjectiveMeasurement::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'objective_id' => $objective->id, 'period_id' => $period->id, 'number' => $period->measurements()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'outcome' => MetricValue::compare($data['value'], $objective->data) ? 'met' : 'missed', 'submitted_by' => $actor->id, 'submitted_by_name' => $actor->name])->fresh();
                $period->fill(['status' => 'in_review', 'latest_measurement_id' => $measurement->id]);
                $task->status = 'in_review';
            } elseif ($action === 'approve') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $this->definition($objective, $period);
                abort_unless(hash_equals($latest->content_hash, $this->guard->hash($latest->data)) && $latest->data['definition_hash'] === $objective->content_hash, 409, 'Saved result or target integrity changed.');
                if (! empty($latest->data['evidence_revision_id'])) {
                    $this->proof($module, (int) $latest->data['evidence_revision_id']);
                }
                if ($latest->outcome === 'missed') {
                    $this->followup($module, $actor, $objective, $latest);
                }
                $latest->fill(['status' => 'approved', 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                $period->fill(['status' => 'approved', 'approved_measurement_id' => $latest->id]);
                $task->fill(['status' => 'completed', 'completed_at' => now()]);
            } elseif ($action === 'return') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $latest->update(['status' => 'returned']);
                $period->status = 'open';
                $task->status = 'open';
            } elseif ($action === 'withdraw') {
                abort_unless($period->status === 'approved' && $period->approved_measurement_id === $latest?->id, 409);
                $latest->update(['status' => 'withdrawn']);
                $period->fill(['status' => 'open', 'approved_measurement_id' => null]);
                $task->fill(['status' => 'open', 'completed_at' => null]);
            } elseif ($action === 'reassign') {
                abort_unless($period->status === 'open', 409, 'Return or withdraw the result before changing its accountable owner.');
                $assignment = Validator::make($input, ['owner_user_id' => ['required', 'integer', 'min:1']])->validate();
                $owner = $this->guard->user($module, (int) $assignment['owner_user_id']);
                $period->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
                $task->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
            } elseif ($action === 'cancel') {
                abort_unless($period->status === 'open' && ! $period->measurements()->exists(), 409, 'Only an unperformed obligation can be cancelled. Return or withdraw actual results with history instead.');
                $period->status = 'cancelled';
                $task->status = 'cancelled';
            } else {
                abort(404);
            }
            $period->version++;
            $period->save();
            $task->version++;
            $task->save();
            $this->guard->event($module, $actor, 'objective_period', $period->id, $action, $meta['reason'], ['before' => $before, 'after' => $period->toArray(), 'measurement' => $period->fresh()->latestMeasurement?->toArray()]);
            $this->guard->event($module, $actor, 'task', $task->id, 'measurement_'.$action, $meta['reason'], ['period_id' => $period->id, 'after' => $task->toArray()]);
        });
    }

    private function definition(PerformanceObjective $objective, ObjectivePeriod $period): void
    {
        abort_unless($objective->approved_at && in_array($objective->status, ['active', 'paused', 'retired'], true) && hash_equals($objective->content_hash, $period->definition_hash) && hash_equals($objective->content_hash, $this->guard->hash($objective->data)), 409, 'This obligation must use its unchanged approved objective definition.');
    }

    private function result(ClientModule $module, PerformanceObjective $objective, array $input): array
    {
        $data = Validator::make($input, [
            'period_start' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'], 'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start'],
            'observed_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_end', 'before_or_equal:'.now($objective->data['timezone'])->toDateString()],
            'value' => ['required', 'string', 'max:32'], 'interpretation' => ['required', 'string', 'max:5000'], 'evidence_reference' => ['required', 'string', 'max:3000'], 'evidence_revision_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();
        $data['value'] = MetricValue::canonical($data['value']);
        if (! empty($data['evidence_revision_id'])) {
            $this->proof($module, (int) $data['evidence_revision_id']);
            $data['evidence_revision_id'] = (int) $data['evidence_revision_id'];
        }
        if (! MetricValue::compare($data['value'], $objective->data)) {
            $followup = Validator::make($input, ['followup_owner_user_id' => ['required', 'integer', 'min:1'], 'followup_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$data['observed_on'], 'before_or_equal:9998-12-31'], 'followup_action' => ['required', 'string', 'max:5000']])->validate();
            $owner = $this->guard->user($module, (int) $followup['followup_owner_user_id']);
            $this->calendar->cutoff($followup['followup_due_date'], $objective->data['timezone']);
            $data += [...$followup, 'followup_owner_user_id' => $owner->id, 'followup_owner_name' => $owner->name];
        }
        $data['definition_hash'] = $objective->content_hash;
        $data['definition'] = Arr::only($objective->data, ['title', 'unit', 'comparator', 'target_low', 'target_high']);

        return $data;
    }

    private function proof(ClientModule $module, int $id): void
    {
        $revision = EvidenceRevision::whereKey($id)->with('item', 'artifact')->first();
        abort_unless($revision && $revision->item->client_module_id === $module->id && $revision->item->client_id === $module->client_id && $revision->item->approved_revision_id === $revision->id && app(EvidenceWorkflow::class)->current($module, $revision), 409, 'Choose a current approved available evidence release in this programme.');
    }

    private function followup(ClientModule $module, ClientUser $actor, PerformanceObjective $objective, ObjectiveMeasurement $measurement): void
    {
        $data = $measurement->data;
        $owner = $this->guard->user($module, (int) $data['followup_owner_user_id']);
        $task = ComplianceTask::create([
            'client_id' => $module->client_id, 'client_module_id' => $module->id, 'objective_measurement_id' => $measurement->id,
            'title' => mb_substr('Target follow-up: '.$objective->title, 0, 255), 'instructions' => $data['followup_action'], 'owner_user_id' => $owner->id, 'owner_name' => $owner->name,
            'due_date' => $data['followup_due_date'], 'due_at' => $this->calendar->cutoff($data['followup_due_date'], $objective->data['timezone']), 'timezone' => $objective->data['timezone'], 'remind_days_before' => 7,
            'origin' => ['kind' => 'objective_followup', 'objective_id' => $objective->id, 'period_id' => $measurement->period_id, 'measurement_id' => $measurement->id, 'measurement_hash' => $measurement->content_hash, 'outcome' => 'missed'],
        ])->fresh();
        $this->guard->event($module, $actor, 'task', $task->id, 'issued', 'Follow-up from reviewed missed objective target.', ['measurement_id' => $measurement->id, 'after' => $task->toArray()]);
    }
}
