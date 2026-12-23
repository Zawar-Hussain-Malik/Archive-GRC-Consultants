<?php

namespace App\Services\Compliance\Reviews;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\ManagementReview;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReviewWorkflow
{
    private const MEETING_TEXT = ['held_on', 'attendees', 'discussion', 'decisions', 'conclusion', 'no_actions_reason'];

    public function __construct(private RegisterGuard $guard, private ReviewInputs $inputs, private ComplianceAccess $access, private TaskCalendar $calendar) {}

    private function plan(ClientModule $module, array $input): array
    {
        $data = Validator::make($input, [
            'title' => ['required', 'string', 'max:255'], 'period_start' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'],
            'period_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_start', 'before_or_equal:9998-12-31'],
            'planned_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_end', 'before_or_equal:9998-12-31'],
            'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())], 'chair_user_id' => ['required', 'integer'],
            'chair_role' => ['required', 'string', 'max:255'], 'authority_basis' => ['required', 'string', 'max:5000'],
        ])->validate();
        $chair = $this->guard->user($module, (int) $data['chair_user_id']);
        if (! $this->access->canApprove($module, $chair)) {
            throw ValidationException::withMessages(['chair_user_id' => 'Select an active client approval authority and document their management mandate.']);
        }
        $data['chair_user_id'] = $chair->id;
        $data['chair_name'] = $chair->name;

        return $data;
    }

    public function create(ClientModule $module, ClientUser $actor, array $input): ManagementReview
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $plan = $this->plan($module, $input);
            $hash = $this->guard->hash($plan);
            $existing = ManagementReview::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'This creation key was already used for a different review.');

                return $existing;
            }
            $review = new ManagementReview([...$plan, 'client_id' => $module->client_id, 'client_module_id' => $module->id, 'request_key' => $meta['request_key'], 'request_hash' => $hash, 'snapshot' => $this->inputs->capture($module), 'data' => ['inputs' => array_fill_keys(array_keys(ReviewInputs::TOPICS), ''), 'meeting' => [...array_fill_keys(self::MEETING_TEXT, ''), 'chair_attended' => false], 'actions' => []]]);
            $review->content_hash = $this->guard->hash($review->package());
            $review->save();
            $review->refresh();
            $this->guard->event($module, $actor, 'management_review', $review->id, 'planned', $meta['reason'], ['after' => $review->toArray()]);

            return $review;
        });
    }

    public function action(ClientModule $module, ClientUser $actor, ManagementReview $review, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $review, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, in_array($action, ['approve', 'return'], true) ? 'approve' : 'edit');
            $review = ManagementReview::whereKey($review->id)->where('client_module_id', $module->id)->where('client_id', $module->client_id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer', 'min:1'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            abort_unless($review->version === (int) $meta['version'] && hash_equals($review->content_hash, $meta['content_hash']), 409, 'Review changed. Reload and inspect the exact saved record.');
            $before = $review->toArray();
            if (in_array($action, ['save', 'refresh', 'submit', 'cancel'], true)) {
                abort_unless($review->status === 'draft', 409, 'Return a submitted review before changing it. Approved and cancelled records are immutable.');
            } else {
                abort_unless($review->status === 'in_review', 409, 'Only a submitted review can be decided.');
            }
            if ($action === 'save') {
                $review->fill($this->plan($module, $input));
                $review->data = $this->draft($input);
            } elseif ($action === 'refresh') {
                $review->snapshot = $this->inputs->capture($module);
            } elseif ($action === 'submit' || $action === 'approve') {
                abort_unless($review->snapshot['sources'] === $this->guard->sources($module), 409, 'Company or activation source changed. Return to draft, refresh inputs and review the current baseline before submission or approval.');
                $this->complete($module, $review);
                if ($action === 'approve') {
                    abort_unless($actor->id === $review->chair_user_id, 403, 'Only the named management chair can approve these decisions.');
                    Validator::make($input, ['confirm_authority' => ['accepted']])->validate();
                    $review->fill(['status' => 'approved', 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()]);
                    $this->issue($module, $actor, $review);
                } else {
                    $review->status = 'in_review';
                }
            } elseif ($action === 'return') {
                $review->status = 'draft';
            } elseif ($action === 'cancel') {
                abort_if(! empty($review->data['meeting']['held_on']) || ! empty($review->data['meeting']['discussion']) || ! empty($review->data['meeting']['decisions']), 409, 'Retain and review actual meeting records; only an unperformed draft may be cancelled.');
                $review->status = 'cancelled';
            } else {
                abort(404);
            }
            $review->version++;
            $review->content_hash = $this->guard->hash($review->package());
            $review->save();
            $this->guard->event($module, $actor, 'management_review', $review->id, $action, $meta['reason'], ['before' => $before, 'after' => $review->toArray()]);
        });
    }

    private function draft(array $input): array
    {
        $rules = ['inputs' => ['nullable', 'array'], 'meeting' => ['nullable', 'array'], 'actions' => ['nullable', 'array', 'max:25'], 'actions.*' => ['array']];
        foreach (array_keys(ReviewInputs::TOPICS) as $key) {
            $rules['inputs.'.$key] = ['nullable', 'string', 'max:10000'];
        }
        foreach (self::MEETING_TEXT as $key) {
            $rules['meeting.'.$key] = $key === 'held_on' ? ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'] : ['nullable', 'string', 'max:10000'];
        }
        $rules['meeting.chair_attended'] = ['nullable', 'boolean'];
        $rules += ['actions.*.title' => ['nullable', 'string', 'max:255'], 'actions.*.instructions' => ['nullable', 'string', 'max:5000'], 'actions.*.resources' => ['nullable', 'string', 'max:2000'], 'actions.*.owner_user_id' => ['nullable', 'integer'], 'actions.*.due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:9998-12-31'], 'actions.*.remind_days_before' => ['nullable', 'integer', 'min:0', 'max:90']];
        $data = Validator::make($input, $rules)->validate();
        $inputs = [];
        foreach (array_keys(ReviewInputs::TOPICS) as $key) {
            $inputs[$key] = $data['inputs'][$key] ?? '';
        }
        $meeting = [];
        foreach (self::MEETING_TEXT as $key) {
            $meeting[$key] = $data['meeting'][$key] ?? '';
        }
        $meeting['chair_attended'] = (bool) ($data['meeting']['chair_attended'] ?? false);
        $actions = [];
        foreach ($data['actions'] ?? [] as $row) {
            $row = Arr::only($row, ['title', 'instructions', 'resources', 'owner_user_id', 'due_date', 'remind_days_before']);
            if (! array_filter(Arr::except($row, ['remind_days_before']), fn ($value) => $value !== null && $value !== '')) {
                continue;
            }
            $row['remind_days_before'] = (int) ($row['remind_days_before'] ?? 7);
            $row['owner_user_id'] = empty($row['owner_user_id']) ? null : (int) $row['owner_user_id'];
            $actions[] = $row;
        }

        return ['inputs' => $inputs, 'meeting' => $meeting, 'actions' => $actions];
    }

    private function complete(ClientModule $module, ManagementReview $review): void
    {
        $data = $review->data;
        $rules = [];
        foreach (array_keys(ReviewInputs::TOPICS) as $key) {
            $rules['inputs.'.$key] = ['required', 'string', 'max:10000'];
        }
        foreach (['attendees', 'discussion', 'decisions', 'conclusion'] as $key) {
            $rules['meeting.'.$key] = ['required', 'string', 'max:10000'];
        }
        $rules += [
            'meeting.held_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$review->period_end->toDateString(), 'before_or_equal:'.now($review->timezone)->toDateString()],
            'meeting.chair_attended' => ['accepted'], 'meeting.no_actions_reason' => [empty($data['actions']) ? 'required' : 'nullable', 'string', 'max:10000'],
            'actions' => ['present', 'array', 'max:25'], 'actions.*.title' => ['required', 'string', 'max:255'],
            'actions.*.instructions' => ['required', 'string', 'max:5000'], 'actions.*.resources' => ['required', 'string', 'max:2000'],
            'actions.*.owner_user_id' => ['required', 'integer', 'min:1'], 'actions.*.due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.($data['meeting']['held_on'] ?: '2000-01-01'), 'before_or_equal:9998-12-31'],
            'actions.*.remind_days_before' => ['required', 'integer', 'min:0', 'max:90'],
        ];
        Validator::make($data, $rules)->validate();
        $chair = $this->guard->user($module, $review->chair_user_id);
        if (! $this->access->canApprove($module, $chair)) {
            throw ValidationException::withMessages(['chair_user_id' => 'The named chair no longer holds active client approval authority. Return the review for an explicit chair change.']);
        }
        foreach ($data['actions'] as $row) {
            $this->guard->user($module, (int) $row['owner_user_id']);
            $this->calendar->cutoff($row['due_date'], $review->timezone);
        }
    }

    private function issue(ClientModule $module, ClientUser $actor, ManagementReview $review): void
    {
        foreach ($review->data['actions'] as $index => $row) {
            $owner = $this->guard->user($module, (int) $row['owner_user_id']);
            $task = ComplianceTask::create([
                'client_id' => $module->client_id, 'client_module_id' => $module->id, 'management_review_id' => $review->id, 'review_action_number' => $index + 1,
                'title' => $row['title'], 'instructions' => $row['instructions']."\n\nResource decision: ".$row['resources'],
                'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $row['due_date'], 'due_at' => $this->calendar->cutoff($row['due_date'], $review->timezone),
                'timezone' => $review->timezone, 'remind_days_before' => $row['remind_days_before'], 'status' => 'open',
                'origin' => ['kind' => 'management_review', 'review_id' => $review->id, 'content_hash' => $review->content_hash, 'action_number' => $index + 1, 'decision' => $row, 'approved_by' => $actor->id],
            ])->fresh();
            $this->guard->event($module, $actor, 'task', $task->id, 'issued', 'Follow-up issued from approved management review '.$review->id.'.', ['review_id' => $review->id, 'action_number' => $index + 1, 'after' => $task->toArray()]);
        }
    }
}
