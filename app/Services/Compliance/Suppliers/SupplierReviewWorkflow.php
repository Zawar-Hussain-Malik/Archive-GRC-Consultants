<?php

namespace App\Services\Compliance\Suppliers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceTask;
use App\Models\EvidenceRevision;
use App\Models\SupplierRecord;
use App\Models\SupplierReviewPeriod;
use App\Models\SupplierReviewSubmission;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupplierReviewWorkflow
{
    public function __construct(private RegisterGuard $guard, private TaskCalendar $calendar) {}

    public function action(ClientModule $module, ClientUser $actor, SupplierRecord $supplier, SupplierReviewPeriod $period, string $action, array $input): void
    {
        DB::transaction(function () use ($module, $actor, $supplier, $period, $action, $input) {
            [$module, $actor] = $this->guard->lock($module, $actor, match ($action) {
                'submit' => 'decision', 'reassign' => 'edit', default => 'approve'
            });
            $supplier = SupplierRecord::whereKey($supplier->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $period = SupplierReviewPeriod::whereKey($period->id)->where('supplier_id', $supplier->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['version' => ['required', 'integer'], 'submission_id' => ['nullable', 'integer', 'min:1'], 'content_hash' => ['nullable', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $latest = $period->latestSubmission;
            abort_unless($period->version === (int) $meta['version'] && ($period->latest_submission_id ?? 0) === (int) ($meta['submission_id'] ?? 0) && hash_equals($latest?->content_hash ?? '', $meta['content_hash'] ?? ''), 409, 'Supplier review changed. Reload the exact saved submission.');
            $task = ComplianceTask::where('supplier_review_period_id', $period->id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $current = $supplier->approved_revision_id === $period->revision_id;
            $before = $period->toArray();
            if ($action !== 'withdraw') {
                abort_unless($current, 409, 'A newer approved supplier profile superseded this review. Open the current source obligation; this is not completion.');
            }
            if ($action === 'submit') {
                abort_unless($period->status === 'open', 409);
                abort_unless($actor->id === $period->owner_user_id, 403, 'Only the named review owner may submit the actual assessment.');
                $revision = $period->revision;
                abort_unless($revision->approved_at && hash_equals($period->revision_hash, $revision->content_hash) && hash_equals($revision->content_hash, $this->guard->hash($revision->data)), 409, 'Approved supplier profile integrity changed.');
                $data = $this->assessment($module, $revision->data, $input);
                $data['profile_hash'] = $revision->content_hash;
                $data['supplier_name'] = $revision->data['supplier_name'];
                $submission = $period->submissions()->create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'supplier_id' => $supplier->id, 'revision_id' => $revision->id, 'number' => $period->submissions()->max('number') + 1, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'submitted_by' => $actor->id, 'submitted_by_name' => $actor->name]);
                $period->fill(['status' => 'in_review', 'latest_submission_id' => $submission->id]);
                $task->status = 'in_review';
            } elseif ($action === 'approve') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                abort_unless(hash_equals($latest->content_hash, $this->guard->hash($latest->data)) && $latest->data['profile_hash'] === $period->revision_hash && $period->revision_hash === $period->revision->content_hash, 409, 'Assessment or profile integrity changed.');
                $decision = Validator::make($input, ['decision' => ['required', 'in:continue,conditional_continue,request_information,plan_suspension,plan_exit'], 'decision_basis' => ['required', 'string', 'max:5000']])->validate();
                if (! empty($latest->data['evidence_revision_id'])) {
                    $this->proof($module, (int) $latest->data['evidence_revision_id']);
                }
                if ($latest->data['recommendation'] !== 'acceptable') {
                    $this->followup($module, $actor, $latest, $period->revision->data['timezone']);
                }
                $latest->fill([...$decision, 'status' => 'approved', 'decision_hash' => $this->guard->hash(['assessment_hash' => $latest->content_hash, ...$decision]), 'approved_by' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()])->save();
                $period->fill(['status' => 'approved', 'approved_submission_id' => $latest->id]);
                $task->fill(['status' => 'completed', 'completed_at' => now()]);
            } elseif ($action === 'return') {
                abort_unless($period->status === 'in_review' && $latest?->status === 'in_review', 409);
                $latest->update(['status' => 'returned']);
                $period->status = 'open';
                $task->status = 'open';
            } elseif ($action === 'withdraw') {
                abort_unless($period->status === 'approved' && $period->approved_submission_id === $latest?->id, 409);
                $latest->update(['status' => 'withdrawn']);
                $period->fill(['status' => $current ? 'open' : 'superseded', 'approved_submission_id' => null]);
                $task->fill(['status' => $current ? 'open' : 'superseded', 'completed_at' => null]);
            } elseif ($action === 'reassign') {
                abort_unless($period->status === 'open', 409, 'Return the pending assessment before reassigning its reviewer.');
                $assignment = Validator::make($input, ['owner_user_id' => ['required', 'integer', 'min:1']])->validate();
                $owner = $this->guard->user($module, (int) $assignment['owner_user_id']);
                $period->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
                $task->fill(['owner_user_id' => $owner->id, 'owner_name' => $owner->name]);
            } elseif ($action === 'cancel') {
                abort_unless($period->status === 'open' && ! $period->submissions()->exists(), 409, 'Only an unperformed obligation can be cancelled. Return or withdraw actual assessments with history.');
                $period->status = 'cancelled';
                $task->status = 'cancelled';
            } else {
                abort(404);
            }
            $period->version++;
            $period->save();
            $task->version++;
            $task->save();
            $this->guard->event($module, $actor, 'supplier_review_period', $period->id, $action, $meta['reason'], ['before' => $before, 'after' => $period->toArray(), 'submission' => $period->fresh()->latestSubmission?->toArray()]);
            $this->guard->event($module, $actor, 'task', $task->id, 'supplier_review_'.$action, $meta['reason'], ['period_id' => $period->id, 'after' => $task->toArray()]);
        });
    }

    private function assessment(ClientModule $module, array $profile, array $input): array
    {
        $rules = ['reviewed_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now($profile['timezone'])->toDateString()], 'recommendation' => ['required', 'in:acceptable,needs_action,unacceptable,insufficient_info'], 'evidence_revision_id' => ['nullable', 'integer', 'min:1']];
        foreach (['scope_reviewed', 'requirements_assessment', 'performance_assessment', 'changes_incidents', 'assurance_assessment', 'limitations', 'evidence_reference'] as $field) {
            $rules[$field] = ['required', 'string', 'max:5000'];
        }
        $data = Validator::make($input, $rules)->validate();
        if (! empty($data['evidence_revision_id'])) {
            $this->proof($module, (int) $data['evidence_revision_id']);
            $data['evidence_revision_id'] = (int) $data['evidence_revision_id'];
        }
        if ($data['recommendation'] !== 'acceptable') {
            $followup = Validator::make($input, ['followup_owner_user_id' => ['required', 'integer', 'min:1'], 'followup_due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$data['reviewed_on'], 'before_or_equal:9998-12-31'], 'followup_action' => ['required', 'string', 'max:5000']])->validate();
            $owner = $this->guard->user($module, (int) $followup['followup_owner_user_id']);
            $this->calendar->cutoff($followup['followup_due_date'], $profile['timezone']);
            $data += [...$followup, 'followup_owner_user_id' => $owner->id, 'followup_owner_name' => $owner->name];
        }

        return $data;
    }

    private function proof(ClientModule $module, int $id): void
    {
        $revision = EvidenceRevision::whereKey($id)->with('item', 'artifact')->first();
        abort_unless($revision && $revision->item->client_id === $module->client_id && $revision->item->client_module_id === $module->id && $revision->item->approved_revision_id === $revision->id && app(EvidenceWorkflow::class)->current($module, $revision), 409, 'Select a currently approved available evidence release in this programme.');
    }

    private function followup(ClientModule $module, ClientUser $actor, SupplierReviewSubmission $submission, string $timezone): void
    {
        $data = $submission->data;
        $owner = $this->guard->user($module, (int) $data['followup_owner_user_id']);
        $task = ComplianceTask::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'supplier_review_submission_id' => $submission->id, 'title' => mb_substr('Supplier follow-up: '.$data['supplier_name'], 0, 255), 'instructions' => $data['followup_action'], 'owner_user_id' => $owner->id, 'owner_name' => $owner->name, 'due_date' => $data['followup_due_date'], 'due_at' => $this->calendar->cutoff($data['followup_due_date'], $timezone), 'timezone' => $timezone, 'remind_days_before' => 7, 'origin' => ['kind' => 'supplier_followup', 'supplier_id' => $submission->supplier_id, 'period_id' => $submission->period_id, 'submission_id' => $submission->id, 'assessment_hash' => $submission->content_hash]])->fresh();
        $this->guard->event($module, $actor, 'task', $task->id, 'issued', 'Follow-up from an approved supplier assessment and named client decision.', ['submission_id' => $submission->id, 'after' => $task->toArray()]);
    }
}
