<?php

namespace Tests\Feature;

use App\Models\AccessReviewPeriod;
use App\Models\AccessReviewScope;
use App\Models\ComplianceTask;
use App\Models\ManagementReview;
use App\Services\Compliance\AccessReviews\AccessReviewSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class AccessReviewsTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-24 12:00:00', 'UTC'));
    }

    private function person($client, string $role = 'member')
    {
        return $client->clientUsers()->create(['name' => 'Synthetic access reviewer', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-access!123', 'role' => $role, 'is_active' => true]);
    }

    private function definition($owner, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'resource_name' => 'Synthetic file service', 'review_scope' => 'Scoped consulting file-service assignments.', 'access_types' => 'Human, privileged and service assignments in this scope.', 'population_source' => 'Synthetic authorised account-entitlement listing AR-1.', 'review_method' => 'Compare actual assignments with employment/service need and authorisation.', 'review_basis' => 'Quarterly because of sensitive client file access.', 'owner_user_id' => $owner->id, 'authority_user_id' => $owner->id, 'authority_role' => 'Business system owner', 'authority_basis' => 'Explicit synthetic delegation for this resource.', 'first_review_due' => '2026-12-25', 'cadence' => 'months', 'interval' => 3, 'timezone' => 'Asia/Karachi', 'remind_days_before' => 7, 'reason' => 'Prepare the synthetic scope and review method.', ...$extra];
    }

    private function scope($module, $owner, array $extra = []): AccessReviewScope
    {
        $this->post('/portal/modules/'.$module->id.'/access-reviews', $this->definition($owner, $extra))->assertSessionHasNoErrors()->assertRedirect();

        return AccessReviewScope::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $scope): string
    {
        return '/portal/modules/'.$module->id.'/access-reviews/'.$scope->id;
    }

    private function token($scope): array
    {
        $scope->refresh();

        return ['version' => $scope->version, 'revision_id' => $scope->latest_revision_id, 'content_hash' => $scope->latestRevision->content_hash, 'confirm' => 1, 'reason' => 'Review exact synthetic scope and schedule.'];
    }

    private function publish($module, $scope): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $scope).'/'.$action, $this->token($scope))->assertSessionHasNoErrors()->assertRedirect();
        }
        $scope->refresh();
    }

    private function period($scope): AccessReviewPeriod
    {
        return $scope->periods()->where('revision_id', $scope->refresh()->approved_revision_id)->orderBy('sequence')->firstOrFail();
    }

    private function reviewUrl($module, $scope, $period): string
    {
        return $this->url($module, $scope).'/periods/'.$period->id;
    }

    private function reviewToken($period, array $extra = []): array
    {
        $period->refresh();

        return ['version' => $period->version, 'submission_id' => $period->latest_submission_id, 'content_hash' => $period->latestSubmission?->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'decision_basis' => 'Reviewed the exact assignment decisions, coverage and follow-up actions under my recorded mandate.', 'reason' => 'Record the actual synthetic access review.', ...$extra];
    }

    private function row(array $extra = []): array
    {
        return ['identity' => 'Synthetic person <sample>', 'account_reference' => 'sample-account', 'account_type' => 'human', 'entitlement' => 'Read client engagement folder', 'business_need' => 'Current assigned consulting engagement.', 'decision' => 'retain', 'rationale' => 'Compared the actual assignment with the supplied authorisation and current need.', ...$extra];
    }

    private function action($owner): array
    {
        return ['followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-30', 'followup_action' => 'Remove the obsolete scoped assignment and record actual verification.'];
    }

    private function assessment(array $extra = []): array
    {
        return ['reviewed_on' => '2026-12-24', 'population_as_of' => '2026-12-23', 'population_total' => 1, 'coverage' => 'complete', 'scope_reviewed' => 'Compared the recorded account-entitlement assignment against the stated scope.', 'evidence_reference' => 'Synthetic listing AR-1 and authorisation reference.', 'limitations' => 'Manual synthetic listing; no direct system connection.', 'conclusion' => 'One actual assignment reviewed under the recorded method.', 'rows' => [$this->row()], ...$extra];
    }

    private function submit($module, $scope, $period, array $extra = []): void
    {
        $this->post($this->reviewUrl($module, $scope, $period).'/submit', [...$this->assessment($extra), ...$this->reviewToken($period)])->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_scope_approval_plans_actual_work_without_reviewing_access(): void
    {
        [, $owner, $module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->assertDatabaseCount('access_review_periods', 0);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->assertNull($period->approved_submission_id);
        $this->assertDatabaseHas('compliance_tasks', ['access_review_period_id' => $period->id, 'status' => 'open']);
        $this->get($this->url($module, $scope))->assertOk()->assertSee('No current reviewed access assessment');
        $this->assertDatabaseCount('access_review_submissions', 0);
    }

    public function test_actual_assignment_review_needs_named_business_authority_and_mandate_confirmation(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client, 'account_owner');
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period);
        $url = $this->reviewUrl($module, $scope, $period).'/approve';
        $this->actingAs($other, 'client')->post($url, $this->reviewToken($period))->assertForbidden();
        $this->actingAs($owner, 'client')->post($url, $this->reviewToken($period, ['confirm_authority' => 0]))->assertSessionHasErrors('confirm_authority');
        $data = $period->refresh()->latestSubmission->data;
        $this->post($url, $this->reviewToken($period))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($data, $period->refresh()->latestSubmission->data);
        $this->assertSame(1, $data['reviewed_count']);
        $this->assertDatabaseHas('compliance_tasks', ['access_review_period_id' => $period->id, 'status' => 'completed']);
        $this->assertDatabaseCount('isms_records', 0);
    }

    public function test_each_nonretain_decision_issues_one_owned_task_only_at_approval(): void
    {
        [, $owner, $module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $rows = [];
        foreach (['remove', 'change', 'investigate'] as $i => $decision) {
            $rows[] = $this->row(['account_reference' => 'account-'.$i, 'decision' => $decision, ...$this->action($owner)]);
        }
        $this->submit($module, $scope, $period, ['population_total' => 3, 'rows' => $rows]);
        $submission = $period->refresh()->latestSubmission;
        $this->assertSame(0, ComplianceTask::where('access_review_submission_id', $submission->id)->count());
        $stale = $this->reviewToken($period);
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $stale)->assertRedirect();
        $this->assertSame(3, ComplianceTask::where('access_review_submission_id', $submission->id)->count());
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $stale)->assertStatus(409);
        $this->assertSame(3, ComplianceTask::where('access_review_submission_id', $submission->id)->count());
    }

    public function test_nonretain_requires_action_owner_date_and_inactive_owner_aborts_approval_atomically(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $worker = $this->person($client);
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        $this->post($url.'/submit', [...$this->assessment(['rows' => [$this->row(['decision' => 'remove'])]]), ...$this->reviewToken($period)])->assertSessionHasErrors(['rows.0.followup_owner_user_id', 'rows.0.followup_due_date', 'rows.0.followup_action']);
        $this->submit($module, $scope, $period, ['population_total' => 2, 'rows' => [$this->row(['decision' => 'change', ...$this->action($owner)]), $this->row(['account_reference' => 'second-account', 'decision' => 'remove', ...$this->action($worker)])]]);
        $worker->update(['is_active' => false]);
        $this->post($url.'/approve', $this->reviewToken($period))->assertSessionHasErrors();
        $this->assertNull($period->refresh()->approved_submission_id);
        $this->assertSame('in_review', $period->status);
        $this->assertSame(0, ComplianceTask::whereNotNull('access_review_submission_id')->count());
    }

    public function test_sampled_unknown_and_incomplete_coverage_require_a_gap_action_and_never_imply_complete(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        foreach (['sample', 'incomplete'] as $coverage) {
            $this->post($url.'/submit', [...$this->assessment(['coverage' => $coverage, 'population_total' => 10]), ...$this->reviewToken($period)])->assertSessionHasErrors(['coverage_owner_user_id', 'coverage_due_date', 'coverage_action']);
        }
        $this->submit($module, $scope, $period, ['coverage' => 'incomplete', 'population_total' => null, 'coverage_owner_user_id' => $owner->id, 'coverage_due_date' => '2026-12-30', 'coverage_action' => 'Obtain the full population and review unassessed assignments.']);
        $this->post($url.'/approve', $this->reviewToken($period))->assertRedirect();
        $this->assertSame('incomplete', $period->refresh()->latestSubmission->data['coverage']);
        $this->assertNull($period->latestSubmission->data['population_total']);
        $this->assertDatabaseHas('compliance_tasks', ['access_review_submission_id' => $period->latest_submission_id, 'access_action_number' => 0, 'status' => 'open']);
    }

    public function test_complete_coverage_checks_assignment_denominator_and_explicit_zero_population(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        foreach ([null, 0, 2] as $total) {
            $this->post($url.'/submit', [...$this->assessment(['population_total' => $total]), ...$this->reviewToken($period)])->assertSessionHasErrors('population_total');
        }
        $this->post($url.'/submit', [...$this->assessment(['population_total' => 0, 'rows' => []]), ...$this->reviewToken($period)])->assertSessionHasErrors('zero_population_basis');
        $this->submit($module, $scope, $period, ['population_total' => 0, 'rows' => [], 'zero_population_basis' => 'Inspected authoritative empty scoped listing AR-0 on the stated date.']);
        $this->assertSame(0, $period->refresh()->latestSubmission->data['reviewed_count']);
    }

    public function test_duplicate_assignments_dates_and_more_than_fifty_rows_fail(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period).'/submit';
        $this->post($url, [...$this->assessment(['population_total' => 2, 'rows' => [$this->row(), $this->row(['account_reference' => ' SAMPLE-ACCOUNT '])]]), ...$this->reviewToken($period)])->assertSessionHasErrors('rows.1.account_reference');
        $this->post($url, [...$this->assessment(['reviewed_on' => '2027-01-01']), ...$this->reviewToken($period)])->assertSessionHasErrors('reviewed_on');
        $this->post($url, [...$this->assessment(['population_as_of' => '2026-12-25']), ...$this->reviewToken($period)])->assertSessionHasErrors('population_as_of');
        $this->post($url, [...$this->assessment(['population_total' => 51, 'rows' => array_fill(0, 51, $this->row())]), ...$this->reviewToken($period)])->assertSessionHasErrors('rows');
    }

    public function test_partial_draft_adds_rows_without_javascript_and_submission_requires_complete_started_rows(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        $this->post($url.'/save', ['rows' => [['identity' => 'Unfinished observation']], 'add_row' => 1, ...$this->reviewToken($period)])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Unfinished observation', $period->refresh()->draft['rows'][0]['identity']);
        $this->assertCount(2, $period->draft['rows']);
        $this->get($url)->assertOk()->assertSee('rows[1][identity]', false)->assertSee('Unfinished observation');
        $this->post($url.'/submit', [...$this->assessment(['rows' => $period->draft['rows']]), ...$this->reviewToken($period)])->assertSessionHasErrors('rows.0.account_reference');
        $this->assertDatabaseCount('access_review_submissions', 0);
    }

    public function test_only_named_reviewer_can_save_or_submit_and_readonly_roles_cannot_approve(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $reviewer = $this->person($client);
        $scope = $this->scope($module, $owner, ['owner_user_id' => $reviewer->id]);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        foreach (['save', 'submit'] as $action) {
            $this->post($url.'/'.$action, [...$this->assessment(), ...$this->reviewToken($period)])->assertForbidden();
        }
        $this->actingAs($reviewer, 'client');
        $this->submit($module, $scope, $period);
        $this->post($url.'/approve', $this->reviewToken($period))->assertForbidden();
        $this->actingAs($owner, 'client');
        $owner->update(['role' => 'viewer']);
        $this->post($url.'/approve', $this->reviewToken($period))->assertForbidden();
    }

    public function test_return_withdraw_and_resubmit_preserve_numbered_content_and_issued_actions(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        $this->submit($module, $scope, $period);
        $first = $period->refresh()->latestSubmission;
        $this->post($url.'/return', $this->reviewToken($period))->assertRedirect();
        $this->submit($module, $scope, $period, ['rows' => [$this->row(['decision' => 'remove', ...$this->action($owner)])]]);
        $this->post($url.'/approve', $this->reviewToken($period))->assertRedirect();
        $second = $period->refresh()->latestSubmission;
        $this->post($url.'/withdraw', $this->reviewToken($period))->assertRedirect();
        $this->assertSame('open', $period->refresh()->status);
        $this->assertNull($period->approved_submission_id);
        $this->assertSame('retain', $first->refresh()->data['rows'][0]['decision']);
        $this->assertSame('withdrawn', $second->refresh()->status);
        $this->assertDatabaseHas('compliance_tasks', ['access_review_submission_id' => $second->id, 'status' => 'open']);
    }

    public function test_draft_scope_preserves_approved_source_and_new_approval_supersedes_pending_work(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $old = $scope->approved_revision_id;
        $period = $this->period($scope);
        $this->submit($module, $scope, $period);
        $this->post($this->url($module, $scope).'/save', [...$this->definition($owner, ['review_scope' => 'Expanded resource boundaries.']), ...$this->token($scope)])->assertRedirect();
        $this->assertSame($old, $scope->refresh()->approved_revision_id);
        $this->publish($module, $scope);
        $this->assertSame('superseded', $period->refresh()->effectiveStatus());
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertStatus(409);
        $this->assertDatabaseHas('compliance_tasks', ['access_review_period_id' => $period->id, 'status' => 'superseded']);
        $this->assertNull($this->period($scope)->approved_submission_id);
    }

    public function test_immediate_source_filter_hides_obsolete_pending_tasks_before_reconciliation(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $revision = $scope->approvedRevision->replicate();
        $revision->number = 2;
        $revision->save();
        $scope->update(['approved_revision_id' => $revision->id]);
        $task = ComplianceTask::where('access_review_period_id', $period->id)->firstOrFail();
        $this->assertSame('superseded', $task->effectiveStatus());
        $this->assertFalse(ComplianceTask::whereKey($task->id)->outstanding()->exists());
        $this->get($this->reviewUrl($module, $scope, $period))->assertOk()->assertDontSee('Save access-review draft');
    }

    public function test_source_task_cannot_replace_access_review(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $task = ComplianceTask::where('access_review_period_id', $period->id)->firstOrFail();
        foreach (['submit', 'approve', 'cancel', 'reschedule', 'reopen'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/'.$action, ['version' => $task->version, 'confirm' => 1, 'reason' => 'Try bypassing source access review.'])->assertStatus(409);
        }
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Source access review')->assertDontSee('Submit task completion');
    }

    public function test_cross_tenant_sources_authorities_and_owner_ids_are_rejected(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        [, $foreign,$foreignModule] = $this->workspace('Foreign access tenant');
        $this->get($this->url($foreignModule, $scope))->assertNotFound();
        $this->get($this->reviewUrl($foreignModule, $scope, $period))->assertNotFound();
        $this->get($this->url($module, $scope).'/snapshot')->assertNotFound();
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/access-reviews', $this->definition($owner, ['authority_user_id' => $foreign->id]))->assertSessionHasErrors();
    }

    public function test_scope_authority_must_hold_current_approval_rights_and_scope_mandate(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $member = $this->person($client);
        $this->post('/portal/modules/'.$module->id.'/access-reviews', $this->definition($owner, ['authority_user_id' => $member->id]))->assertSessionHasErrors('authority_user_id');
        $this->post('/portal/modules/'.$module->id.'/access-reviews', $this->definition($owner, ['authority_basis' => '']))->assertSessionHasErrors('authority_basis');
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period);
        $owner->update(['is_active' => false]);
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertRedirect('/portal/login');
    }

    public function test_suspended_blocked_archived_and_scope_source_boundaries(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $module->update(['access_status' => 'suspended']);
        $this->get($this->url($module, $scope))->assertOk();
        $this->post($this->url($module, $scope).'/submit', $this->token($scope))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->url($module, $scope))->assertNotFound();
        $module->update(['access_status' => 'granted']);
        $activation = $module->currentActivation->replicate();
        $activation->number = 2;
        $activation->save();
        $module->update(['current_activation_id' => $activation->id]);
        $this->post($this->url($module, $scope).'/submit', $this->token($scope))->assertStatus(409);
        $client->update(['status' => 'archived']);
        $this->post('/portal/modules/'.$module->id.'/access-reviews', $this->definition($owner))->assertForbidden();
    }

    public function test_replay_create_and_stale_forms_are_rejected_without_duplicates(): void
    {
        [, $owner,$module] = $this->workspace();
        $input = $this->definition($owner);
        $this->post('/portal/modules/'.$module->id.'/access-reviews', $input)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/access-reviews', $input)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/access-reviews', [...$input, 'resource_name' => 'Different resource'])->assertStatus(409);
        $scope = AccessReviewScope::firstOrFail();
        $stale = $this->token($scope);
        $this->post($this->url($module, $scope).'/save', [...$input, ...$stale])->assertRedirect();
        $this->post($this->url($module, $scope).'/submit', $stale)->assertStatus(409);
        $this->assertDatabaseCount('access_review_scopes', 1);
    }

    public function test_evidence_withdrawal_between_submission_and_approval_blocks_result(): void
    {
        Storage::fake('local');
        config(['documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        [$client,$owner,$module] = $this->workspace();
        $this->retention($client, $owner);
        $item = $this->upload($module);
        $this->approveEvidence($module, $item);
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period, ['evidence_revision_id' => $item->refresh()->approved_revision_id]);
        $this->post('/portal/modules/'.$module->id.'/evidence/'.$item->id.'/withdraw', $this->exact($item))->assertRedirect();
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertStatus(409);
        $this->assertNull($period->refresh()->approved_submission_id);
    }

    public function test_anchored_schedule_pause_resume_retire_and_bounded_catchup(): void
    {
        $this->travelTo(Carbon::parse('2026-01-30 12:00:00', 'UTC'));
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner, ['first_review_due' => '2026-01-31', 'interval' => 1]);
        $this->publish($module, $scope);
        $this->assertSame(['2026-01-31', '2026-02-28'], $scope->periods()->orderBy('sequence')->get()->map(fn ($p) => $p->due_date->toDateString())->all());
        $this->post($this->url($module, $scope).'/pause', $this->token($scope))->assertRedirect();
        $this->travelTo(Carbon::parse('2026-04-01', 'UTC'));
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(2, $scope->periods()->count());
        $this->post($this->url($module, $scope).'/resume', $this->token($scope))->assertRedirect();
        $this->assertDatabaseHas('access_review_periods', ['scope_id' => $scope->id, 'due_date' => '2026-03-31']);
        $this->post($this->url($module, $scope).'/retire', $this->token($scope))->assertRedirect();
        $backlog = $this->scope($module, $owner, ['first_review_due' => '2020-01-01', 'cadence' => 'days', 'interval' => 1]);
        $this->publish($module, $backlog);
        $this->assertSame(100, $backlog->periods()->count());
    }

    public function test_bad_calendar_isolation_and_reminder_deduplication(): void
    {
        [, $owner,$module] = $this->workspace();
        $bad = $this->scope($module, $owner);
        $this->publish($module, $bad);
        $good = $this->scope($module, $owner, ['resource_name' => 'Independent access scope', 'cadence' => 'once', 'interval' => 1]);
        $this->publish($module, $good);
        $revision = $bad->approvedRevision;
        $data = $revision->data;
        $data['cadence'] = 'broken';
        $revision->update(['data' => $data]);
        $cursor = $revision->next_index;
        Mail::fake();
        $this->artisan('compliance:run-tasks')->assertFailed();
        $this->artisan('compliance:run-tasks')->assertFailed();
        $this->assertSame($cursor, $revision->refresh()->next_index);
        $this->assertNotNull($revision->generation_error);
        $this->assertSame(1, $owner->portalNotifications()->where('title', 'like', '%Independent access scope%')->count());
        Mail::assertNothingSent();
    }

    public function test_owner_reassignment_and_only_unperformed_cancellation(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $worker = $this->person($client);
        $scope = $this->scope($module, $owner, ['owner_user_id' => $worker->id]);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $worker->update(['is_active' => false]);
        $url = $this->reviewUrl($module, $scope, $period);
        $this->post($url.'/reassign', [...$this->reviewToken($period), 'owner_user_id' => $owner->id])->assertRedirect();
        $this->assertSame($owner->id, $period->refresh()->owner_user_id);
        $this->assertSame('2026-12-25', $period->due_date->toDateString());
        $this->post($url.'/save', ['rows' => [['identity' => 'Actual started observation']], ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/cancel', $this->reviewToken($period))->assertStatus(409);
        $this->post($url.'/save', ['rows' => [], ...$this->reviewToken($period)])->assertRedirect();
        $this->post($url.'/cancel', $this->reviewToken($period))->assertRedirect();
        $this->assertSame('cancelled', $period->refresh()->status);
        $this->assertNull($period->approved_submission_id);
    }

    public function test_management_snapshot_captures_actual_coverage_and_preserves_older_packs(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period);
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/reviews', ['request_key' => (string) Str::uuid(), 'title' => 'Access inputs', 'period_start' => '2026-12-01', 'period_end' => '2026-12-24', 'planned_on' => '2026-12-24', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $owner->id, 'chair_role' => 'Director', 'authority_basis' => 'Recorded synthetic management mandate.', 'reason' => 'Capture actual access-review coverage.'])->assertRedirect();
        $review = ManagementReview::latest('id')->firstOrFail();
        $this->assertSame(1, $review->snapshot['access_reviews']['total']);
        $this->assertSame('complete', $review->snapshot['access_reviews']['references'][0]['data']['coverage']);
        $frozen = $review->snapshot;
        $this->post($this->url($module, $scope).'/save', [...$this->definition($owner, ['review_scope' => 'Changed resource scope.']), ...$this->token($scope)])->assertRedirect();
        $this->publish($module, $scope);
        $this->assertSame($frozen, $review->refresh()->snapshot);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk()->assertSee('Synthetic file service');
        $legacy = $review->snapshot;
        unset($legacy['access_scopes'],$legacy['access_reviews']);
        $review->update(['snapshot' => $legacy]);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk();
    }

    public function test_malformed_nested_form_values_recover_and_exact_owner_and_authority_searches_reach_beyond_limit(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $url = $this->reviewUrl($module, $scope, $period);
        $this->from($url)->post($url.'/save', ['rows' => [['identity' => ['invalid'], 'followup_owner_user_id' => ['invalid']]], ...$this->reviewToken($period)])->assertSessionHasErrors();
        $this->get($url)->assertOk();
        $this->from($this->url($module, $scope))->post($this->url($module, $scope).'/save', [...$this->definition($owner), ...$this->token($scope), 'resource_name' => ['invalid'], 'authority_user_id' => ['invalid']])->assertSessionHasErrors();
        $this->get($this->url($module, $scope))->assertOk();
        for ($i = 0; $i < 101; $i++) {
            $this->person($client);
        } $last = $this->person($client, 'account_owner');
        $this->get('/portal/modules/'.$module->id.'/access-reviews?owner_search=%23'.$last->id.'&authority_search=%23'.$last->id)->assertOk()->assertSee('value="'.$last->id.'"', false);
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Access reviews');
    }

    public function test_inactive_or_demoted_reviewer_cannot_have_a_pending_review_approved(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reviewer = $this->person($client);
        $scope = $this->scope($module, $owner, ['owner_user_id' => $reviewer->id]);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->actingAs($reviewer, 'client');
        $this->submit($module, $scope, $period);
        $this->actingAs($owner, 'client');
        foreach ([['is_active' => false], ['is_active' => true, 'role' => 'viewer']] as $change) {
            $reviewer->update($change);
            $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertSessionHasErrors();
            $this->assertNull($period->refresh()->approved_submission_id);
        }
    }

    private function verboseRows(int $count, bool $actions, $owner): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = $this->row(['identity' => str_repeat('i', 255), 'account_reference' => 'account-'.$i.str_repeat('a', 200), 'entitlement' => $actions ? str_repeat('e', 1000) : 'Synthetic entitlement', 'business_need' => $actions ? str_repeat('b', 2000) : 'Synthetic current need', 'rationale' => str_repeat('r', 2000), ...($actions ? ['decision' => 'remove', ...$this->action($owner), 'followup_action' => str_repeat('x', 2000)] : [])]);
        }

        return $rows;
    }

    public function test_access_event_metadata_references_large_immutable_content_without_duplicating_it(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period, ['population_total' => 25, 'rows' => $this->verboseRows(25, true, $owner)]);
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertSessionHasNoErrors()->assertRedirect();
        $event = DB::table('isms_events')->where('subject_type', 'access_review_period')->where('subject_id', $period->id)->where('action', 'approve')->first();
        $this->assertLessThan(65536, strlen($event->metadata));
        $this->assertSame($period->refresh()->latestSubmission->content_hash, json_decode($event->metadata, true)['submission']['content_hash']);
    }

    public function test_management_access_inputs_have_a_byte_budget_and_explicit_omission_counts(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period, ['population_total' => 50, 'rows' => $this->verboseRows(50, false, $owner)]);
        $this->post($this->reviewUrl($module, $scope, $period).'/approve', $this->reviewToken($period))->assertRedirect();
        $source = $period->refresh()->latestSubmission;
        for ($i = 1; $i < 11; $i++) {
            $copy = $period->replicate();
            $copy->fill(['sequence' => $i, 'latest_submission_id' => null, 'approved_submission_id' => null])->save();
            $submission = $source->replicate();
            $submission->period_id = $copy->id;
            $submission->save();
            $copy->update(['latest_submission_id' => $submission->id, 'approved_submission_id' => $submission->id]);
        }
        $snapshot = app(AccessReviewSnapshot::class)->capture($module);
        $this->assertLessThanOrEqual(65536, strlen(json_encode($snapshot, JSON_THROW_ON_ERROR)));
        $this->assertSame(11, $snapshot['access_reviews']['total']);
        $this->assertTrue($snapshot['access_reviews']['details_summarised']);
        $this->assertArrayNotHasKey('rows', $snapshot['access_reviews']['references'][0]['data']);
        $this->assertSame(50, $snapshot['access_reviews']['references'][0]['data']['reviewed_count']);
    }

    public function test_large_utf8_or_verbose_inputs_fail_validation_before_database_writes(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->post($this->reviewUrl($module, $scope, $period).'/submit', [...$this->assessment(['population_total' => 50, 'rows' => $this->verboseRows(50, true, $owner)]), ...$this->reviewToken($period)])->assertSessionHasErrors('rows');
        $this->assertDatabaseCount('access_review_submissions', 0);
    }

    public function test_history_pagination_keeps_exact_latest_submission_visible_for_decisions(): void
    {
        [, $owner, $module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $period = $this->period($scope);
        $this->submit($module, $scope, $period, ['rows' => [$this->row(['account_reference' => 'latest-assignment-only'])]]);
        $this->get($this->reviewUrl($module, $scope, $period).'?submissions_page=2')->assertOk()->assertSee('Current submission used by decision forms')->assertSee('latest-assignment-only');
    }

    public function test_access_migration_can_roundtrip_its_source_foreign_keys(): void
    {
        $this->assertTrue(app()->environment('testing'));
        if (config('database.default') === 'mysql') {
            $this->assertSame('archive_laravel_testing', config('database.connections.mysql.database'));
        }
        $migration = require database_path('migrations/2026_12_24_000015_create_access_reviews.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('access_review_scopes'));
        $migration->up();
        $this->assertTrue(Schema::hasTable('access_review_scopes'));
    }

    public function test_private_export_retains_current_approved_scope_beyond_bounded_draft_history(): void
    {
        [, $owner,$module] = $this->workspace();
        $scope = $this->scope($module, $owner);
        $this->publish($module, $scope);
        $approved = $scope->approvedRevision;
        for ($n = 2; $n <= 101; $n++) {
            $draft = $approved->replicate();
            $draft->fill(['number' => $n, 'approved_at' => null, 'approved_by' => null, 'approved_by_name' => null])->save();
        }
        $scope->update(['latest_revision_id' => $draft->id, 'status' => 'draft']);
        $this->get($this->url($module, $scope).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonCount(100, 'revisions')->assertJsonPath('approved_scope.id', $approved->id)->assertJsonPath('coverage.revisions_total', 101);
    }
}
