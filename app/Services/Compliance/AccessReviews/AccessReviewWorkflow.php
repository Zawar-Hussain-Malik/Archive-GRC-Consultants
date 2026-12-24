<?php

namespace App\Services\Compliance\AccessReviews;

use App\Models\AccessReviewPeriod;
use App\Models\AccessReviewScope;
use App\Models\AccessReviewSubmission;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AccessReviewWorkflow
{
    public function __construct(private RegisterGuard $guard, private AccessAssessment $assessments, private TaskCalendar $calendar) {}

    public function action(ClientModule $module, ClientUser $actor, AccessReviewScope $scope, AccessReviewPeriod $period, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $scope, $period, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, match ($action) {
                'save', 'submit' => 'decision', 'reassign' => 'edit', default => 'approve'
            });
            $scope = AccessReviewScope::whereKey($scope->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $period = AccessReviewPeriod::whereKey($period->id)->where('scope_id', $scope->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'submission_id' => ['nullable', 'integer', 'min:1'], 'content_hash' => ['nullable', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $latest = $period->latestSubmission;
            abort_unless($period->version === (int) $meta['version'] && ($period->latest_submission_id ?? 0) === (int) ($meta['submission_id'] ?? 0) && hash_equals($latest?->content_hash ?? '', $meta['content_hash'] ?? ''), 409, 'Access review changed. Reload the exact saved record.');
            $task = ComplianceTask::where('access_review_period_id', $period->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $current = $scope->approved_revision_id === $period->revision_id;
            if ($action !== 'withdraw') {
                abort_unless($current, 409, 'A newer approved scope superseded this obligation; it is not completed.');
            }
            $before = $this->state($period);
            if (in_array($action, ['save', 'submit'], true)) {
                abort_unless($period->status === 'open', 409);
                abort_unless($period->owner_user_id === $actor->id, 403, 'Only the named reviewer can prepare or submit this actual review.');
                $revision = $period->revision;
                abort_unless($revision->approved_at && hash_equals($period->revision_hash, $revision->content_hash) && hash_equals($revision->content_hash, $this->guard->hash($revision->data)), 409, 'Approved access scope integrity changed.');
                if ($action === 'save') {
                    $data = $this->assessments->draft($input);
                    if (! empty($input['add_row'])) {
                        if (count($data['rows']) >= 50) {
                            throw ValidationException::withMessages(['rows' => 'Up to50rows are supported; split larger complete populations into narrower scopes.']);
                        } $data['rows'][] = [];
                    }
                    $period->draft = $data;
                } else {
                    $data = $this->assessments->complete($module, $revision->data, $input);
                    $submission = $period->submissions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'scope_id' => $scope->id, 'revision_id' => $revision->id, 'number' => $period->submissions()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'submitted_by' => $actor->id, 'submitted_by_name' => $actor->name]);
                    $period->fill(['status' => 'in_review', 'latest_submission_id' => $submission->id, 'draft' => null]);
                    $task->status = 'in_review';
                }
            } elseif ($action === 'approve') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $this->guard->user($module, $period->owner_user_id);
                $revision = $period->revision;
                abort_unless($revision->approved_at && hash_equals($period->revision_hash, $revision->content_hash) && hash_equals($revision->content_hash, $this->guard->hash($revision->data)) && hash_equals($latest->content_hash, $this->guard->hash($latest->data)) && $latest->data['scope_hash'] === $revision->content_hash, 409, 'Access review or source integrity changed.');
                $authority = app(AccessScopeWorkflow::class)->authority($module, (int) $revision->data['authority_user_id']);
                abort_unless($actor->id === $authority->id, 403, 'Only the named business authority may approve this access review.');
                $decision = Validator::make($input, ['confirm_authority' => ['accepted'], 'decision_basis' => ['required', 'string', 'max:5000']])->validate();
                $checked = $this->assessments->complete($module, $revision->data, $latest->data);
                if (! empty($checked['evidence_revision_id'])) {
                    $this->assessments->proof($module, (int) $checked['evidence_revision_id']);
                }
                foreach ($latest->data['rows'] as $index => $row) {
                    if ($row['decision'] !== 'retain') {
                        $this->issue($module, $actor, $latest, $index + 1, $row, 'followup_', $revision->data['timezone']);
                    }
                }
                if ($latest->data['coverage'] !== 'complete') {
                    $this->issue($module, $actor, $latest, 0, $latest->data, 'coverage_', $revision->data['timezone']);
                }
                $latest->fill(['status' => 'approved', 'decision' => 'recorded', 'decision_basis' => $decision['decision_basis'], 'decision_hash' => $this->guard->hash(['assessment_hash' => $latest->content_hash, 'decision_basis' => $decision['decision_basis'], 'authority_user_id' => $actor->id]), 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                $period->fill(['status' => 'approved', 'approved_submission_id' => $latest->id]);
                $task->fill(['status' => 'completed', 'completed_at' => now()]);
            } elseif ($action === 'return') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $latest->update(['status' => 'returned']);
                $period->fill(['status' => 'open', 'draft' => $latest->data]);
                $task->status = 'open';
            } elseif ($action === 'withdraw') {
                abort_unless($period->status === 'approved' && $period->approved_submission_id === $latest?->id, 409);
                $latest->update(['status' => 'withdrawn']);
                $period->fill(['status' => $current ? 'open' : 'superseded', 'approved_submission_id' => null, 'draft' => $current ? $latest->data : null]);
                $task->fill(['status' => $current ? 'open' : 'superseded', 'completed_at' => null]);
            } elseif ($action === 'reassign') {
                abort_unless($period->status === 'open', 409);
                $id = Validator::make($input, ['owner_user_id' => ['required', 'integer', 'min:1']])->validate()['owner_user_id'];
                $owner = $this->guard->user($module, (int) $id);
                $period->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
                $task->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
            } elseif ($action === 'cancel') {
                $draft = $period->draft ?? [];
                $started = array_filter($draft, fn ($v, $k) => $k !== 'rows' && $v !== null && $v !== '', ARRAY_FILTER_USE_BOTH);
                foreach ($draft['rows'] ?? [] as $row) {
                    if (array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                        $started[] = true;
                    }
                }
                abort_unless($period->status === 'open' && ! $period->submissions()->exists() && ! $started, 409, 'Only an unperformed obligation without started observations can be cancelled.');
                $period->status = 'cancelled';
                $task->status = 'cancelled';
            } else {
                abort(404);
            }
            $period->version++;
            $period->save();
            $task->version++;
            $task->save();
            $submission = $period->fresh()->latestSubmission;
            $this->guard->event($module, $actor, 'access_review_period', $period->id, $action, $meta['reason'], ['before' => $before, 'after' => $this->state($period), 'submission' => $submission?->only(['id', 'number', 'content_hash', 'status', 'decision_hash', 'approved_by', 'approved_at'])]);
            $this->guard->event($module, $actor, 'task', $task->id, 'access_review_'.$action, $meta['reason'], ['period_id' => $period->id, 'after' => $task->toArray()]);
        });
    }

    private function state(AccessReviewPeriod $period): array
    {
        return [...$period->only(['id', 'scope_id', 'revision_id', 'revision_hash', 'sequence', 'owner_user_id', 'owner_name', 'due_date', 'due_at', 'status', 'version', 'latest_submission_id', 'approved_submission_id']), 'draft_hash' => $period->draft === null ? null : $this->guard->hash($period->draft), 'draft_rows' => count($period->draft['rows'] ?? [])];
    }

    private function issue(ClientModule $module, ClientUser $actor, AccessReviewSubmission $submission, int $number, array $data, string $prefix, string $timezone): void
    {
        $owner = $this->guard->user($module, (int) $data[$prefix.'owner_user_id']);
        $task = ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'access_review_submission_id' => $submission->id, 'access_action_number' => $number, 'title' => mb_substr(($number === 0 ? 'Access coverage follow-up: ' : 'Access change follow-up: ').$submission->data['resource_name'], 0, 255), 'instructions' => ($number === 0 ? 'Coverage gap. ' : 'Assignment '.$number.': '.$data['account_reference'].' / '.$data['entitlement'].'. Decision: '.$data['decision'].'. ').$data[$prefix.'action'], 'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $data[$prefix.'due_date'], 'due_at' => $this->calendar->cutoff($data[$prefix.'due_date'], $timezone), 'timezone' => $timezone, 'remind_days_before' => 7, 'origin' => ['kind' => 'access_followup', 'scope_id' => $submission->scope_id, 'period_id' => $submission->period_id, 'submission_id' => $submission->id, 'action_number' => $number, 'assessment_hash' => $submission->content_hash]])->fresh();
        $this->guard->event($module, $actor, 'task', $task->id, 'issued', 'Owned follow-up from named-authority-approved access review; no live account change is claimed.', ['submission_id' => $submission->id, 'action_number' => $number, 'after' => $task->toArray()]);
    }
}
