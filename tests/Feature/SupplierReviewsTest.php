<?php

namespace Tests\Feature;

use App\Models\ComplianceTask;
use App\Models\ManagementReview;
use App\Models\SupplierRecord;
use App\Models\SupplierReviewPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class SupplierReviewsTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-24 12:00:00', 'UTC'));
    }

    private function person($client)
    {
        return $client->clientUsers()->create(['name' => 'Supplier owner <sample>', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-supplier!123', 'role' => 'member', 'is_active' => true]);
    }

    private function profileInput($owner, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'supplier_name' => 'Synthetic Cloud Service', 'service' => 'Hosted consulting file service and scoped support.', 'owner_user_id' => $owner->id, 'information_access' => 'Client engagement files; support access by request.', 'dependencies' => 'Cloud hosting region and declared subprocessor chain.', 'criticality' => 'high', 'criticality_basis' => 'Loss of availability would delay in-scope consulting delivery.', 'contract_reference' => 'Synthetic agreement SUP-01 and security schedule.', 'requirements' => 'Review agreed access, recovery, incident notice and exit arrangements.', 'review_method' => 'Inspect contract references, operational performance, changes and supplier assurance.', 'review_basis' => 'Quarterly review selected because of service dependency and information access.', 'first_review_due' => '2026-12-25', 'cadence' => 'months', 'interval' => 3, 'timezone' => 'Asia/Karachi', 'remind_days_before' => 7, 'reason' => 'Prepare supplier facts and risk-based review plan.', ...$extra];
    }

    private function supplier($module, $owner, array $extra = []): SupplierRecord
    {
        $this->post('/portal/modules/'.$module->id.'/suppliers', $this->profileInput($owner, $extra))->assertSessionHasNoErrors()->assertRedirect();

        return SupplierRecord::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $supplier): string
    {
        return '/portal/modules/'.$module->id.'/suppliers/'.$supplier->id;
    }

    private function supplierToken($supplier, array $extra = []): array
    {
        $supplier->refresh();

        return ['version' => $supplier->version, 'revision_id' => $supplier->latest_revision_id, 'content_hash' => $supplier->latestRevision->content_hash, 'confirm' => 1, 'reason' => 'Review the exact supplier facts and review schedule.', ...$extra];
    }

    private function approveSupplier($module, $supplier): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $supplier).'/'.$action, $this->supplierToken($supplier))->assertSessionHasNoErrors()->assertRedirect();
        }
    }

    private function period($supplier): SupplierReviewPeriod
    {
        return SupplierReviewPeriod::where('supplier_id', $supplier->id)->where('revision_id', $supplier->refresh()->approved_revision_id)->orderBy('sequence')->firstOrFail();
    }

    private function periodUrl($module, $supplier, $period): string
    {
        return $this->url($module, $supplier).'/reviews/'.$period->id;
    }

    private function reviewToken($period, array $extra = []): array
    {
        $period->refresh();

        return ['version' => $period->version, 'submission_id' => $period->latest_submission_id, 'content_hash' => $period->latestSubmission?->content_hash, 'confirm' => 1, 'reason' => 'Review the exact actual supplier assessment and evidence.', ...$extra];
    }

    private function reviewInput(array $extra = []): array
    {
        return ['reviewed_on' => '2026-12-24', 'scope_reviewed' => 'Hosted file service, support access and recorded requirements.', 'requirements_assessment' => 'Checked agreement SUP-01 and security schedule against the declared service.', 'performance_assessment' => 'Reviewed the synthetic service report and reported availability events.', 'changes_incidents' => 'Asked about material service/subprocessor changes and incidents; none reported in the supplied record.', 'assurance_assessment' => 'Reviewed the supplied assurance references and documented coverage limitations.', 'limitations' => 'Desk-based review of synthetic references; no independent technical test.', 'evidence_reference' => 'Synthetic review report SR-24 and supplier assurance pack.', 'recommendation' => 'acceptable', ...$extra];
    }

    private function followup($owner): array
    {
        return ['followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-30', 'followup_action' => 'Obtain missing assurance and document the resulting supplier decision.'];
    }

    private function decision(): array
    {
        return ['decision' => 'continue', 'decision_basis' => 'Reviewed this actual assessment, scope, limitations and supporting references.'];
    }

    public function test_profile_approval_issues_review_work_without_claiming_actual_assessment(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->assertDatabaseCount('supplier_review_periods', 0);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $this->assertSame($supplier->approved_revision_id, $period->revision_id);
        $this->assertNull($period->approved_submission_id);
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_period_id' => $period->id, 'status' => 'open']);
        $this->get($this->url($module, $supplier))->assertOk()->assertSee('No current reviewed assessment');
        $this->assertDatabaseCount('supplier_review_submissions', 0);
    }

    public function test_draft_changes_preserve_published_facts_and_profile_reapproval_supersedes_open_old_source_work(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner, ['cadence' => 'once', 'interval' => 1]);
        $this->approveSupplier($module, $supplier);
        $oldRevision = $supplier->refresh()->approved_revision_id;
        $oldPeriod = $this->period($supplier);
        $this->post($this->url($module, $supplier).'/save', [...$this->profileInput($owner, ['supplier_name' => 'Changed profile proposal', 'cadence' => 'once', 'interval' => 1]), ...$this->supplierToken($supplier)])->assertRedirect();
        $this->assertSame($oldRevision, $supplier->refresh()->approved_revision_id);
        $this->assertNotSame($oldRevision, $supplier->latest_revision_id);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, SupplierReviewPeriod::where('supplier_id', $supplier->id)->count());
        $this->approveSupplier($module, $supplier);
        $this->assertSame('superseded', $oldPeriod->refresh()->effectiveStatus());
        $this->assertNull($oldPeriod->approved_submission_id);
        $this->post($this->periodUrl($module, $supplier, $oldPeriod).'/submit', [...$this->reviewInput(), ...$this->reviewToken($oldPeriod)])->assertStatus(409);
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_period_id' => $oldPeriod->id, 'status' => 'superseded']);
        $this->assertDatabaseCount('supplier_review_submissions', 0);
    }

    public function test_actual_assessment_and_named_client_decision_complete_only_the_source_obligation(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(), ...$this->reviewToken($period)])->assertSessionHasNoErrors()->assertRedirect();
        $submission = $period->refresh()->latestSubmission;
        $data = $submission->data;
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period)])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($submission->id, $period->refresh()->approved_submission_id);
        $this->assertSame($data, $submission->refresh()->data);
        $this->assertSame($owner->id, $submission->approved_by);
        $this->assertSame('continue', $submission->decision);
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_period_id' => $period->id, 'status' => 'completed']);
        $this->assertDatabaseCount('isms_records', 0);
    }

    public function test_nonacceptable_recommendations_require_owned_actions_and_issue_them_only_on_approval(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        foreach (['needs_action', 'unacceptable', 'insufficient_info'] as $outcome) {
            $this->post($url.'/submit', [...$this->reviewInput(['recommendation' => $outcome]), ...$this->reviewToken($period)])->assertSessionHasErrors(['followup_owner_user_id', 'followup_due_date', 'followup_action']);
        }
        $this->post($url.'/submit', [...$this->reviewInput(['recommendation' => 'insufficient_info']), ...$this->followup($owner), ...$this->reviewToken($period)])->assertRedirect();
        $id = $period->refresh()->latest_submission_id;
        $this->assertDatabaseMissing('compliance_tasks', ['supplier_review_submission_id' => $id]);
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period), 'decision' => 'request_information'])->assertRedirect();
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_submission_id' => $id, 'status' => 'open']);
        $this->assertSame('active', $supplier->refresh()->lifecycle);
    }

    public function test_owner_only_submission_and_approver_only_decisions_are_enforced(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $member = $this->person($client);
        $supplier = $this->supplier($module, $member);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(), ...$this->reviewToken($period)])->assertForbidden();
        $this->actingAs($member, 'client')->post($url.'/submit', [...$this->reviewInput(), ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period)])->assertForbidden();
    }

    public function test_missing_actual_information_future_dates_and_missing_client_decisions_do_not_publish(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(['reviewed_on' => '2027-01-01', 'evidence_reference' => '']), ...$this->reviewToken($period)])->assertSessionHasErrors(['reviewed_on', 'evidence_reference']);
        $this->post($url.'/submit', [...$this->reviewInput(), ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/approve', $this->reviewToken($period))->assertSessionHasErrors(['decision', 'decision_basis']);
        $this->assertNull($period->refresh()->approved_submission_id);
    }

    public function test_return_withdraw_and_resubmission_keep_immutable_numbered_content(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(), ...$this->reviewToken($period)])->assertRedirect();
        $first = $period->refresh()->latestSubmission;
        $this->post($url.'/return', $this->reviewToken($period))->assertRedirect();
        $this->post($url.'/submit', [...$this->reviewInput(['performance_assessment' => 'Corrected service report and documented its limitations.']), ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/withdraw', $this->reviewToken($period))->assertRedirect();
        $this->assertNull($period->refresh()->approved_submission_id);
        $this->assertSame('open', $period->status);
        $this->assertSame('Reviewed the synthetic service report and reported availability events.', $first->refresh()->data['performance_assessment']);
        $this->assertDatabaseCount('supplier_review_submissions', 2);
    }

    public function test_replay_stale_forms_and_changed_payloads_cannot_duplicate_profiles_or_followups(): void
    {
        [, $owner, $module] = $this->workspace();
        $data = $this->profileInput($owner);
        $this->post('/portal/modules/'.$module->id.'/suppliers', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/suppliers', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/suppliers', [...$data, 'service' => 'Different service'])->assertStatus(409);
        $supplier = SupplierRecord::firstOrFail();
        $old = $this->supplierToken($supplier);
        $this->post($this->url($module, $supplier).'/save', [...$data, ...$old, 'supplier_name' => 'Updated supplier'])->assertRedirect();
        $this->post($this->url($module, $supplier).'/submit', $old)->assertStatus(409);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(['recommendation' => 'needs_action']), ...$this->followup($owner), ...$this->reviewToken($period)])->assertRedirect();
        $stale = $this->reviewToken($period);
        $this->post($url.'/approve', [...$this->decision(), ...$stale])->assertRedirect();
        $this->post($url.'/approve', [...$this->decision(), ...$stale])->assertStatus(409);
        $this->assertDatabaseCount('supplier_records', 1);
        $this->assertSame(1, ComplianceTask::whereNotNull('supplier_review_submission_id')->count());
    }

    public function test_source_task_cannot_replace_actual_supplier_assessment(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $task = ComplianceTask::where('supplier_review_period_id', $period->id)->firstOrFail();
        foreach (['submit', 'approve', 'cancel', 'reschedule'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/'.$action, ['version' => $task->version, 'confirm' => 1, 'reason' => 'Try bypassing the actual source review.'])->assertStatus(409);
        }
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Source supplier review')->assertDontSee('Submit task completion');
    }

    public function test_cross_tenant_nested_sources_and_owners_are_rejected(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        [, $foreignOwner, $foreignModule] = $this->workspace('Foreign supplier tenant');
        $this->get($this->url($foreignModule, $supplier))->assertNotFound();
        $this->get($this->periodUrl($foreignModule, $supplier, $period))->assertNotFound();
        $this->get($this->url($module, $supplier).'/snapshot')->assertNotFound();
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/suppliers', $this->profileInput($foreignOwner))->assertSessionHasErrors('owner_user_id');
    }

    public function test_suspended_blocked_archived_and_base_viewer_boundaries_remain(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $module->update(['access_status' => 'suspended']);
        $this->get($this->url($module, $supplier))->assertOk();
        $this->post($this->url($module, $supplier).'/submit', $this->supplierToken($supplier))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->url($module, $supplier))->assertNotFound();
        $module->update(['access_status' => 'granted']);
        $owner->update(['role' => 'viewer']);
        $this->post($this->url($module, $supplier).'/approve', $this->supplierToken($supplier))->assertForbidden();
        $owner->update(['role' => 'account_owner']);
        $client->update(['status' => 'archived']);
        $this->post('/portal/modules/'.$module->id.'/suppliers', $this->profileInput($owner))->assertForbidden();
    }

    public function test_company_scope_change_requires_profile_rebase_and_exact_reapproval(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $activation = $module->currentActivation->replicate();
        $activation->number = 2;
        $activation->save();
        $module->update(['current_activation_id' => $activation->id]);
        $this->post($this->url($module, $supplier).'/submit', $this->supplierToken($supplier))->assertStatus(409);
        $this->post($this->url($module, $supplier).'/save', [...$this->profileInput($owner), ...$this->supplierToken($supplier)])->assertRedirect();
        $this->approveSupplier($module, $supplier);
        $this->assertSame($activation->id, $supplier->refresh()->approvedRevision->data['sources']['activation_id']);
    }

    public function test_pending_old_source_tasks_are_hidden_immediately_before_reconciliation(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner, ['cadence' => 'once', 'interval' => 1]);
        $this->approveSupplier($module, $supplier);
        $oldPeriod = $this->period($supplier);
        $revision = $supplier->approvedRevision->replicate();
        $revision->number = 2;
        $revision->save();
        $supplier->update(['approved_revision_id' => $revision->id]);
        $task = ComplianceTask::where('supplier_review_period_id', $oldPeriod->id)->firstOrFail();
        $this->assertSame('superseded', $task->effectiveStatus());
        $this->assertFalse(ComplianceTask::whereKey($task->id)->outstanding()->exists());
        $this->get($this->periodUrl($module, $supplier, $oldPeriod))->assertOk()->assertDontSee('Submit actual supplier assessment');
    }

    public function test_anchored_periods_pause_resume_and_retirement_retain_unperformed_work(): void
    {
        $this->travelTo(Carbon::parse('2026-01-30 12:00:00', 'UTC'));
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner, ['first_review_due' => '2026-01-31', 'interval' => 1]);
        $this->approveSupplier($module, $supplier);
        $this->assertSame(['2026-01-31', '2026-02-28'], $supplier->periods()->orderBy('sequence')->get()->map(fn ($p) => $p->due_date->toDateString())->all());
        $this->post($this->url($module, $supplier).'/pause', $this->supplierToken($supplier))->assertRedirect();
        $this->travelTo(Carbon::parse('2026-04-01 12:00:00', 'UTC'));
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(2, $supplier->periods()->count());
        $this->post($this->url($module, $supplier).'/resume', $this->supplierToken($supplier))->assertRedirect();
        $this->assertDatabaseHas('supplier_review_periods', ['supplier_id' => $supplier->id, 'due_date' => '2026-03-31', 'status' => 'open']);
        $this->post($this->url($module, $supplier).'/retire', $this->supplierToken($supplier))->assertRedirect();
        $this->assertGreaterThanOrEqual(3, $supplier->periods()->count());
        $this->assertDatabaseCount('supplier_review_submissions', 0);
    }

    public function test_bounded_catchup_and_bad_calendar_isolation_preserve_other_reminders(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner, ['first_review_due' => '2020-01-01', 'cadence' => 'days', 'interval' => 1]);
        $this->approveSupplier($module, $supplier);
        $this->assertSame(100, $supplier->periods()->count());
        $other = $this->supplier($module, $owner, ['supplier_name' => 'Independent supplier', 'cadence' => 'once', 'interval' => 1]);
        $this->approveSupplier($module, $other);
        $revision = $supplier->refresh()->approvedRevision;
        $data = $revision->data;
        $data['cadence'] = 'broken';
        $revision->update(['data' => $data]);
        $cursor = $revision->next_index;
        $this->artisan('compliance:run-tasks')->assertFailed();
        $this->assertSame($cursor, $revision->refresh()->next_index);
        $this->assertNotNull($revision->generation_error);
        $this->assertTrue($owner->portalNotifications()->where('title', 'like', '%Independent supplier%')->exists());
    }

    public function test_review_owner_reassignment_does_not_change_profile_or_due_date(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $former = $this->person($client);
        $supplier = $this->supplier($module, $former);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $former->update(['is_active' => false]);
        $hash = $supplier->refresh()->approvedRevision->content_hash;
        $this->post($this->periodUrl($module, $supplier, $period).'/reassign', [...$this->reviewToken($period), 'owner_user_id' => $owner->id])->assertRedirect();
        $this->assertSame($owner->id, $period->refresh()->owner_user_id);
        $this->assertSame($hash, $supplier->refresh()->approvedRevision->content_hash);
        $this->assertSame('2026-12-25', $period->due_date->toDateString());
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_period_id' => $period->id, 'owner_user_id' => $owner->id]);
    }

    public function test_unperformed_period_cancellation_does_not_claim_completion(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $this->post($this->periodUrl($module, $supplier, $period).'/cancel', $this->reviewToken($period))->assertRedirect();
        $this->assertSame('cancelled', $period->refresh()->status);
        $this->assertNull($period->approved_submission_id);
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_period_id' => $period->id, 'status' => 'cancelled']);
    }

    public function test_inactive_followup_owner_at_approval_rolls_back_all_decision_side_effects(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $assignee = $this->person($client);
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(['recommendation' => 'needs_action']), ...$this->followup($assignee), ...$this->reviewToken($period)])->assertRedirect();
        $assignee->update(['is_active' => false]);
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period)])->assertSessionHasErrors('owner_user_id');
        $this->assertNull($period->refresh()->approved_submission_id);
        $this->assertDatabaseMissing('compliance_tasks', ['supplier_review_submission_id' => $period->latest_submission_id]);
        $this->assertDatabaseHas('compliance_tasks', ['supplier_review_period_id' => $period->id, 'status' => 'in_review']);
    }

    public function test_uploaded_evidence_must_remain_current_at_review_approval(): void
    {
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        [$client, $owner, $module] = $this->workspace();
        $this->retention($client, $owner);
        $evidence = $this->upload($module);
        $this->approveEvidence($module, $evidence);
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(['evidence_revision_id' => $evidence->refresh()->approved_revision_id]), ...$this->reviewToken($period)])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$evidence->id.'/withdraw', $this->exact($evidence))->assertRedirect();
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period)])->assertStatus(409);
    }

    public function test_local_reminders_are_deduplicated_and_do_not_send_email(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner, ['cadence' => 'once', 'interval' => 1]);
        $this->approveSupplier($module, $supplier);
        Mail::fake();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, $owner->portalNotifications()->count());
        $this->travel(3)->days();
        $this->get($this->url($module, $supplier))->assertOk()->assertSee('Overdue');
        Mail::assertNothingSent();
    }

    public function test_management_review_captures_actual_decisions_and_retains_old_pack_after_profile_change(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $period = $this->period($supplier);
        $url = $this->periodUrl($module, $supplier, $period);
        $this->post($url.'/submit', [...$this->reviewInput(), ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/approve', [...$this->decision(), ...$this->reviewToken($period)])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/reviews', ['request_key' => (string) Str::uuid(), 'title' => 'Supplier management inputs', 'period_start' => '2026-12-01', 'period_end' => '2026-12-24', 'planned_on' => '2026-12-24', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $owner->id, 'chair_role' => 'Director', 'authority_basis' => 'Documented management mandate', 'reason' => 'Capture actual supplier assessment.'])->assertRedirect();
        $review = ManagementReview::latest('id')->firstOrFail();
        $this->assertSame(1, $review->snapshot['supplier_reviews']['total']);
        $this->assertSame('continue', $review->snapshot['supplier_reviews']['references'][0]['decision']);
        $frozen = $review->snapshot;
        $this->post($this->url($module, $supplier).'/save', [...$this->profileInput($owner, ['service' => 'Changed service scope']), ...$this->supplierToken($supplier)])->assertRedirect();
        $this->approveSupplier($module, $supplier);
        $this->assertSame($frozen, $review->refresh()->snapshot);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk()->assertSee('Synthetic Cloud Service');
        $this->post('/portal/modules/'.$module->id.'/reviews/'.$review->id.'/refresh', ['version' => $review->version, 'content_hash' => $review->content_hash, 'confirm' => 1, 'reason' => 'Explicitly refresh the current approved supplier profile.'])->assertRedirect();
        $this->assertSame(0, $review->refresh()->snapshot['supplier_reviews']['total']);
        $legacy = $review->snapshot;
        unset($legacy['suppliers'], $legacy['supplier_reviews']);
        $review->update(['snapshot' => $legacy]);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk();
    }

    public function test_export_keeps_operative_approved_profile_beyond_bounded_draft_history(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->approveSupplier($module, $supplier);
        $approved = $supplier->refresh()->approvedRevision;
        for ($n = 2; $n <= 101; $n++) {
            $draft = $approved->replicate();
            $draft->fill(['number' => $n, 'approved_by' => null, 'approved_by_name' => null, 'approved_at' => null])->save();
        }
        $supplier->update(['latest_revision_id' => $draft->id, 'status' => 'draft']);
        $response = $this->get($this->url($module, $supplier).'/snapshot')->assertOk();
        $response->assertJsonCount(100, 'revisions')->assertJsonPath('approved_profile.id', $approved->id)->assertJsonPath('approved_profile.data.requirements', $approved->data['requirements'])->assertJsonPath('coverage.revisions_total', 101);
        $this->assertNotContains($approved->id, array_column($response->json('revisions'), 'id'));
    }

    public function test_profile_and_review_pages_recover_malformed_values_and_export_privately(): void
    {
        [, $owner, $module] = $this->workspace();
        $supplier = $this->supplier($module, $owner);
        $this->get($this->url($module, $supplier).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/portal/modules/'.$module->id.'/suppliers?owner_search=%23'.$owner->id)->assertOk()->assertSee('Synthetic Cloud Service');
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Supplier reviews');
        $this->from($this->url($module, $supplier))->post($this->url($module, $supplier).'/save', [...$this->profileInput($owner), ...$this->supplierToken($supplier), 'supplier_name' => ['invalid'], 'owner_user_id' => ['invalid']])->assertSessionHasErrors();
        $this->get($this->url($module, $supplier))->assertOk();
    }
}
