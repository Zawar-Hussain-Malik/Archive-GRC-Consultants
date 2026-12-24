<?php

namespace App\Services\Compliance\Metrics;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\PerformanceObjective;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ObjectiveWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    private function definition(ClientModule $module, array $input): array
    {
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:255'], 'purpose' => ['required', 'string', 'max:5000'], 'scope' => ['required', 'string', 'max:5000'],
            'owner_user_id' => ['required', 'integer'], 'method' => ['required', 'string', 'max:5000'], 'data_source' => ['required', 'string', 'max:3000'],
            'unit' => ['required', 'string', 'max:80'], 'comparator' => ['required', 'in:at_least,at_most,between'], 'target_low' => ['required', 'string', 'max:32'], 'target_high' => ['nullable', 'string', 'max:32'],
            'first_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'], 'cadence' => ['required', 'in:once,days,weeks,months,years'],
            'interval' => ['required', 'integer', 'min:1', 'max:365'], 'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())], 'remind_days_before' => ['required', 'integer', 'min:0', 'max:90'],
        ])->validate();
        $data['target_low'] = MetricValue::canonical($data['target_low'], 'target_low');
        $data['target_high'] = $data['comparator'] === 'between' ? MetricValue::canonical((string) ($data['target_high'] ?? ''), 'target_high') : null;
        if ($data['comparator'] === 'between' && MetricValue::scaled($data['target_high']) < MetricValue::scaled($data['target_low'])) {
            throw ValidationException::withMessages(['target_high' => 'The upper target must be at least the lower target.']);
        }
        if ($data['cadence'] === 'once' && (int) $data['interval'] !== 1) {
            throw ValidationException::withMessages(['interval' => 'Use interval 1 for a one-time measurement.']);
        }
        $owner = $this->guard->user($module, (int) $data['owner_user_id']);
        $data['owner_user_id'] = $owner->id;
        $data['owner_name'] = $owner->name;
        $data['interval'] = (int) $data['interval'];
        $data['remind_days_before'] = (int) $data['remind_days_before'];
        $this->calendar->cutoff($data['first_due_date'], $data['timezone']);

        return $data;
    }

    public function create(ClientModule $module, ClientUser $actor, array $input): PerformanceObjective
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $data = $this->definition($module, $input);
            $requestHash = $this->guard->hash($data);
            $existing = PerformanceObjective::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $requestHash), 409, 'Creation key already used for different objective input.');

                return $existing;
            }
            $data['sources'] = $this->guard->sources($module);
            $objective = PerformanceObjective::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => $data['title'], 'owner_user_id' => $data['owner_user_id'], 'data' => $data, 'content_hash' => $this->guard->hash($data), 'request_key' => $meta['request_key'], 'request_hash' => $requestHash])->fresh();
            $this->guard->event($module, $actor, 'objective', $objective->id, 'created', $meta['reason'], ['after' => $objective->toArray()]);

            return $objective;
        });
    }

    public function action(ClientModule $module, ClientUser $actor, PerformanceObjective $objective, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $objective, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, in_array($action, ['approve', 'return', 'retire'], true) ? 'approve' : 'edit');
            $objective = PerformanceObjective::whereKey($objective->id)->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            abort_unless($objective->version === (int) $meta['version'] && hash_equals($objective->content_hash, $meta['content_hash']), 409, 'Objective changed. Reload the exact definition.');
            $before = $objective->toArray();
            if ($action === 'save') {
                abort_unless($objective->status === 'draft' && ! $objective->approved_at, 409, 'Published definitions are immutable. Explicitly retire or pause the old series and approve a new objective for a changed method/target.');
                $data = $this->definition($module, $input);
                $data['sources'] = $this->guard->sources($module);
                $objective->fill(['title' => $data['title'], 'owner_user_id' => $data['owner_user_id'], 'data' => $data, 'content_hash' => $this->guard->hash($data)]);
            } elseif ($action === 'submit' || $action === 'approve') {
                abort_unless($objective->status === ($action === 'submit' ? 'draft' : 'in_review') && ! $objective->approved_at, 409);
                abort_unless($objective->data['sources'] === $this->guard->sources($module), 409, 'Company/scope changed. Return to draft, explicitly save against the current baseline and review again.');
                $this->guard->user($module, $objective->owner_user_id);
                $objective->status = $action === 'submit' ? 'in_review' : 'active';
                if ($action === 'approve') {
                    $objective->fill(['approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()]);
                }
            } elseif ($action === 'return') {
                abort_unless($objective->status === 'in_review' && ! $objective->approved_at, 409);
                $objective->status = 'draft';
            } elseif (in_array($action, ['pause', 'resume', 'retire'], true)) {
                abort_unless($objective->approved_at && in_array($objective->status, $action === 'resume' ? ['paused'] : ['active', 'paused'], true), 409);
                $objective->status = match ($action) {
                    'pause' => 'paused', 'resume' => 'active', 'retire' => 'retired'
                };
            } else {
                abort(404);
            }
            $objective->version++;
            $objective->save();
            if (in_array($action, ['approve', 'resume'], true)) {
                app(ObjectiveRunner::class)->materialise($module, $objective);
            }
            $this->guard->event($module, $actor, 'objective', $objective->id, $action, $meta['reason'], ['before' => $before, 'after' => $objective->fresh()->toArray()]);
        });
    }
}
