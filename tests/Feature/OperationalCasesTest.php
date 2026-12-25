<?php

namespace Tests\Feature;

use App\Models\ComplianceTask;
use App\Models\IsmsRecord;
use App\Models\ManagementReview;
use App\Models\OperationalCase;
use App\Services\Compliance\Operations\OperationSnapshot;
use App\Services\Compliance\Registers\RegisterGuard;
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

class OperationalCasesTest extends TestCase
{
    use EvidenceFixtures;
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-26 12:00:00', 'UTC'));
    }

    private function person($client, string $role = 'member')
    {
        return $client->clientUsers()->create(['name' => 'Synthetic operator', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-operations!123', 'role' => $role, 'is_active' => true]);
    }

    private function requestData($owner, string $kind, array $extra = []): array
    {
        $specific = match ($kind) {
            'incidents' => ['discovered_at' => '2026-12-25T10:00', 'occurred_at' => '2026-12-25T09:00', 'classification' => 'incident', 'severity' => 'moderate', 'impact' => 'Synthetic information exposure is under investigation.', 'affected_assets' => 'Synthetic scoped client-information store.', 'triage' => 'Classified from the observed synthetic alert.', 'response_taken' => 'Restricted synthetic sharing while preserving the report.', 'communication_decisions' => 'Owner records required internal/external communication decisions; no delivery by platform.', 'evidence_reference' => 'Synthetic event timeline INC-1.'],
            'changes' => ['proposed_change' => 'Change the synthetic scoped sharing workflow.', 'affected_scope' => 'Synthetic consulting workspace.', 'impact_risk' => 'Assess availability and information disclosure impacts.', 'test_plan' => 'Test restricted access and service availability.', 'implementation_plan' => 'Apply the documented synthetic steps.', 'rollback_plan' => 'Restore the prior reviewed configuration if checks fail.', 'planned_on' => '2026-12-27', 'change_mode' => 'planned'],
            'exceptions' => ['rule_reference' => 'Synthetic control requirement EX-1.', 'rationale' => 'Temporary dependency prevents the intended configuration.', 'compensating_measures' => 'Restrict access and inspect synthetic activity daily.', 'residual_risk' => 'Client-declared limited exposure; no automatic risk acceptance.', 'monitoring_plan' => 'Inspect daily and remove the exception when remediated.', 'starts_on' => '2026-12-26', 'expires_on' => '2027-01-02'],
        };

        return ['request_key' => (string) Str::uuid(), 'title' => 'Synthetic '.$kind.' case', 'owner_user_id' => $owner->id, 'authority_user_id' => $owner->id, 'authority_role' => 'Named business/risk authority', 'authority_basis' => 'Documented synthetic operational decision mandate.', 'due_date' => '2026-12-31', 'timezone' => 'Asia/Karachi', 'reason' => 'Record synthetic operating facts and proposed decision.', ...$specific, ...$extra];
    }

    private function makeCase($module, $owner, string $kind = 'incidents', array $extra = [])
    {
        $this->post('/portal/modules/'.$module->id.'/operations/'.$kind, $this->requestData($owner, $kind, $extra))->assertSessionHasNoErrors()->assertRedirect();

        return OperationalCase::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function url($module, $case): string
    {
        return '/portal/modules/'.$module->id.'/operations/'.$case->kind.'/'.$case->id;
    }

    private function token($case, array $extra = []): array
    {
        $case->refresh();

        return ['case_id' => $case->id, 'version' => $case->version, 'revision_id' => $case->latest_revision_id, 'content_hash' => $case->latestRevision->content_hash, 'phase' => $case->latestRevision->phase, 'approved_request_id' => $case->approved_request_id, 'confirm' => 1, 'confirm_authority' => 1, 'decision_basis' => 'Reviewed exact actual content, evidence and limitations under the recorded mandate.', 'reason' => 'Synthetic review of this exact saved operating record.', ...$extra];
    }

    private function publishRequest($module, $case): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post($this->url($module, $case).'/'.$action, $this->token($case))->assertSessionHasNoErrors()->assertRedirect();
        }
        $case->refresh();
    }

    private function actual(string $kind, array $extra = []): array
    {
        return ['performed_on' => '2026-12-26', 'outcome' => match ($kind) {
            'incidents' => 'resolved', 'changes' => 'successful', 'exceptions' => 'remediated'
        }, 'observations' => 'Synthetic actual operating observations.', 'evidence_reference' => 'Synthetic operating evidence OP-1.', 'limitations' => 'One synthetic manually observed case; no automatic technical verification.', 'no_followup_basis' => 'No outstanding synthetic action identified by this actual assessment.', ...match ($kind) {
            'incidents' => ['response_result' => 'Sharing restriction and actual review completed.', 'cause_analysis' => 'Synthetic workflow gap caused the observed event.', 'closure_basis' => 'Observed the affected data and verified the response result.'],
            'changes' => ['test_result' => 'Actual restricted-access and availability checks passed.', 'implementation_result' => 'Applied the reviewed steps and observed the result.', 'rollback_result' => 'Rollback was not required; prior state retained for recovery.'],
            'exceptions' => ['compensating_review' => 'Reviewed actual daily restrictions and monitoring.', 'end_basis' => 'Underlying requirement restored and temporary permission ended.'],
        }, ...$extra];
    }

    private function submitActual($module, $case, array $extra = []): void
    {
        $this->post($this->url($module, $case).'/save_result', [...$this->actual($case->kind, $extra), ...$this->token($case)])->assertSessionHasNoErrors()->assertRedirect();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_incident_triage_approval_is_separate_from_actual_closure(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->assertDatabaseCount('compliance_tasks', 0);
        $this->publishRequest($module, $case);
        $this->assertSame('active', $case->fresh()->status);
        $this->assertNull($case->fresh()->closed_revision_id);
        $this->assertDatabaseHas('compliance_tasks', ['operational_case_id' => $case->id, 'status' => 'open']);
        $this->get($this->url($module, $case))->assertOk()->assertSee('No approved actual closure');
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('closed', $case->fresh()->status);
        $this->assertDatabaseHas('compliance_tasks', ['operational_case_id' => $case->id, 'status' => 'completed']);
    }

    public function test_change_approval_does_not_claim_implementation_and_actual_results_are_separate(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes');
        $this->publishRequest($module, $case);
        $request = $case->fresh()->approvedRequest;
        $this->assertArrayNotHasKey('implementation_result', $request->data['fields']);
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('successful', $case->fresh()->closedRevision->data['fields']['outcome']);
        $this->assertSame($request->id, $case->fresh()->approved_request_id);
    }

    public function test_exception_effectiveness_has_start_expiry_and_no_automatic_renewal(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions', ['starts_on' => '2026-12-27']);
        $this->publishRequest($module, $case);
        $this->assertFalse($case->fresh()->exceptionEffective());
        $this->travelTo(Carbon::parse('2026-12-27 12:00', 'UTC'));
        $this->assertTrue($case->fresh()->exceptionEffective());
        $this->travelTo(Carbon::parse('2027-01-02 19:00', 'UTC'));
        $this->assertFalse($case->fresh()->exceptionEffective());
        $this->assertSame('expired', $case->fresh()->effectiveStatus());
        $this->assertDatabaseHas('compliance_tasks', ['operational_case_id' => $case->id, 'status' => 'open']);
    }

    public function test_partial_request_drafts_can_be_saved_but_not_submitted_as_complete(): void
    {
        [, $owner, $module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/operations/incidents', ['request_key' => (string) Str::uuid(), 'title' => 'Incomplete event', 'owner_user_id' => $owner->id, 'authority_user_id' => $owner->id, 'authority_role' => 'Business authority', 'authority_basis' => 'Explicit mandate', 'timezone' => 'UTC', 'due_date' => '2026-12-31', 'reason' => 'Save known facts first.'])->assertRedirect()->assertSessionHasNoErrors();
        $case = OperationalCase::firstOrFail();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('discovered_at');
        $this->assertSame('open', $case->fresh()->status);
    }

    public function test_incident_times_use_record_timezone_and_unknown_occurrence_is_explicit(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'incidents', ['occurred_at' => null]);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('occurrence_basis');
        $data = $this->requestData($owner, 'incidents', ['occurred_at' => null, 'occurrence_basis' => 'Only discovery is known from this sample.']);
        $this->post($this->url($module, $case).'/save_request', [...$data, ...$this->token($case)])->assertRedirect()->assertSessionHasNoErrors();
        $this->publishRequest($module, $case);
        $bad = $this->makeCase($module, $owner, 'incidents', ['discovered_at' => '2026-12-27T10:00']);
        $this->post($this->url($module, $bad).'/submit', $this->token($bad))->assertSessionHasErrors('discovered_at');
    }

    public function test_discovery_before_known_occurrence_is_rejected(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'incidents', ['occurred_at' => '2026-12-25T11:00']);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('discovered_at');
    }

    public function test_planned_change_cannot_gain_backdated_authorisation_or_result(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes', ['planned_on' => '2026-12-25']);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('planned_on');
        $case = $this->makeCase($module, $owner, 'changes');
        $this->publishRequest($module, $case);
        $this->post($this->url($module, $case).'/save_result', [...$this->actual('changes', ['performed_on' => '2026-12-25']), ...$this->token($case)])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('performed_on');
    }

    public function test_retrospective_change_needs_emergency_basis_and_remains_labelled(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes', ['planned_on' => '2026-12-24', 'change_mode' => 'retrospective']);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('emergency_basis');
        $this->post($this->url($module, $case).'/save_request', [...$this->requestData($owner, 'changes', ['planned_on' => '2026-12-24', 'change_mode' => 'retrospective', 'emergency_basis' => 'Synthetic emergency response already performed; request retrospective review only.']), ...$this->token($case)])->assertRedirect()->assertSessionHasNoErrors();
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['performed_on' => '2026-12-24']);
        $this->get($this->url($module, $case))->assertOk()->assertSee('Retrospective review')->assertSee('does not establish prior authorisation');
    }

    public function test_expired_or_backdated_exception_cannot_be_approved(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions', ['starts_on' => '2026-12-25']);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('starts_on');
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2027-01-03 12:00', 'UTC'));
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertSessionHasErrors();
        $this->assertNull($case->fresh()->approved_request_id);
    }

    public function test_only_named_eligible_authority_can_approve_and_must_confirm_mandate(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client, 'account_owner');
        $case = $this->makeCase($module, $owner);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertRedirect();
        $this->actingAs($other, 'client')->post($this->url($module, $case).'/approve', $this->token($case))->assertForbidden();
        $this->actingAs($owner, 'client')->post($this->url($module, $case).'/approve', $this->token($case, ['confirm_authority' => 0]))->assertSessionHasErrors('confirm_authority');
        $this->assertDatabaseCount('compliance_tasks', 0);
    }

    public function test_exact_tokens_prevent_replay_and_cross_record_submission(): void
    {
        [, $owner, $module] = $this->workspace();
        $a = $this->makeCase($module, $owner);
        $b = $this->makeCase($module, $owner);
        $token = $this->token($a);
        $this->post($this->url($module, $b).'/submit', $token)->assertStatus(409);
        $this->post($this->url($module, $a).'/submit', $token)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url($module, $a).'/submit', $token)->assertStatus(409);
        $this->assertDatabaseCount('operational_decisions', 1);
    }

    public function test_return_correction_pins_latest_content_on_history_page_two(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/return', $this->token($case))->assertRedirect();
        $this->submitActual($module, $case, ['observations' => 'Corrected actual observation UNIQUE-LATEST-OP.']);
        $this->get($this->url($module, $case).'?revisions_page=2')->assertOk()->assertSee('Exact latest saved content')->assertSee('UNIQUE-LATEST-OP');
        $this->assertCount(3, $case->fresh()->revisions);
    }

    public function test_partial_or_failed_change_requires_owned_followup_issued_once(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes');
        $this->publishRequest($module, $case);
        $this->post($this->url($module, $case).'/save_result', [...$this->actual('changes', ['outcome' => 'partial']), ...$this->token($case)])->assertRedirect();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('followup_action');
        $this->submitActual($module, $case, ['outcome' => 'partial', 'followup_action' => 'Complete and retest the remaining synthetic steps.', 'followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-31']);
        $token = $this->token($case);
        $this->post($this->url($module, $case).'/approve', $token)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url($module, $case).'/approve', $token)->assertStatus(409);
        $this->assertSame(1, ComplianceTask::whereNotNull('operational_revision_id')->count());
        $this->assertSame('partial', $case->fresh()->closedRevision->data['fields']['outcome']);
    }

    public function test_inactive_followup_owner_blocks_approval_atomically(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $followup = $this->person($client);
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['followup_action' => 'Complete synthetic improvement.', 'followup_owner_user_id' => $followup->id, 'followup_due_date' => '2026-12-31']);
        $followup->update(['is_active' => false]);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertSessionHasErrors();
        $this->assertSame('result_review', $case->fresh()->status);
        $this->assertSame(0, ComplianceTask::whereNotNull('operational_revision_id')->count());
        $this->assertDatabaseHas('compliance_tasks', ['operational_case_id' => $case->id, 'status' => 'in_review']);
    }

    public function test_actual_results_require_owner_and_cannot_use_future_dates(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client, 'account_owner');
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->actingAs($other, 'client')->post($this->url($module, $case).'/save_result', [...$this->actual('incidents'), ...$this->token($case)])->assertForbidden();
        $this->actingAs($owner, 'client')->post($this->url($module, $case).'/save_result', [...$this->actual('incidents', ['performed_on' => '2026-12-27']), ...$this->token($case)])->assertRedirect();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('performed_on');
    }

    public function test_source_task_cannot_bypass_operating_record_closure(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $task = ComplianceTask::where('operational_case_id', $case->id)->firstOrFail();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', ['version' => $task->version, 'reason' => 'Attempt ordinary completion.', 'confirm' => 1, 'performed_on' => '2026-12-26', 'result' => 'Attempted bypass', 'evidence_reference' => 'Synthetic bypass'])->assertStatus(409);
    }

    public function test_withdrawal_and_reopening_preserve_prior_closure_and_followups(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['followup_action' => 'Improve the synthetic process.', 'followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-31']);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect();
        $closed = $case->fresh()->closed_revision_id;
        $this->post($this->url($module, $case).'/reopen', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('active', $case->fresh()->status);
        $this->assertSame($closed, $case->fresh()->closed_revision_id);
        $this->post($this->url($module, $case).'/withdraw', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('withdrawn', $case->fresh()->status);
        $this->assertSame(1, ComplianceTask::whereNotNull('operational_revision_id')->where('status', 'open')->count());
    }

    public function test_reassignment_records_new_mandate_and_keeps_original_request(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $new = $this->person($client, 'account_owner');
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $original = $case->fresh()->approvedRequest->data;
        $this->post($this->url($module, $case).'/reassign', [...$this->token($case), 'owner_user_id' => $new->id, 'authority_user_id' => $new->id, 'authority_role' => 'Replacement business authority', 'authority_basis' => 'Documented replacement operational mandate.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($original, $case->fresh()->approvedRequest->data);
        $this->post($this->url($module, $case).'/save_result', [...$this->actual('incidents'), ...$this->token($case)])->assertForbidden();
        $this->actingAs($new, 'client');
        $this->submitActual($module, $case);
        $this->assertSame($new->id, $case->fresh()->latestRevision->data['assignment']['authority_user_id']);
    }

    public function test_changed_baseline_disables_exception_immediately_and_result_requires_explanation(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $module->update(['current_activation_id' => null]);
        $this->assertFalse($case->fresh()->exceptionEffective());
        $this->assertSame('source_changed', $case->fresh()->effectiveStatus());
    }

    public function test_wrong_tenant_kind_and_readonly_programme_boundaries(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->get('/portal/modules/'.$module->id.'/operations/changes/'.$case->id)->assertNotFound();
        $viewer = $this->person($client, 'viewer');
        $this->actingAs($viewer, 'client')->get($this->url($module, $case))->assertOk();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertForbidden();
        $this->actingAs($owner, 'client');
        $module->update(['access_status' => 'suspended']);
        $this->get($this->url($module, $case))->assertOk();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->url($module, $case))->assertNotFound();
        [, $foreign] = $this->workspace('Foreign operation client');
        $this->actingAs($foreign, 'client')->get($this->url($module, $case))->assertNotFound();
    }

    public function test_private_export_keeps_operative_request_separate_and_anonymous_access_redirects(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $this->get($this->url($module, $case).'/snapshot')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertJsonPath('approved_request.id', $case->fresh()->approved_request_id)->assertJsonCount(2, 'revisions');
        auth('client')->logout();
        $this->get($this->url($module, $case).'/snapshot')->assertRedirect('/portal/login');
    }

    public function test_revision_and_decision_bodies_are_immutable_and_large_drafts_rejected(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertRedirect();
        foreach ([$case->fresh()->latestRevision, $case->decisions()->firstOrFail()] as $record) {
            try {
                $record->update(['content_hash' => str_repeat('a', 64)]);
                $this->fail('Immutable record updated.');
            } catch (\LogicException $e) {
                $this->assertStringContainsString('cannot', $e->getMessage());
            }
        }
        $big = $this->requestData($owner, 'incidents', ['impact' => str_repeat('多', 8000), 'affected_assets' => str_repeat('多', 8000), 'triage' => str_repeat('多', 8000)]);
        $this->post('/portal/modules/'.$module->id.'/operations/incidents', $big)->assertSessionHasErrors('content');
    }

    public function test_source_task_views_link_operating_record_and_hide_ordinary_completion_forms(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $task = ComplianceTask::where('operational_case_id', $case->id)->firstOrFail();
        $this->get('/portal/modules/'.$module->id.'/tasks/'.$task->id)->assertOk()->assertSee('Source operating record')->assertDontSee('Submit actual completion');
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Incidents, changes and exceptions');
    }

    public function test_frozen_management_summary_and_legacy_packs_remain_readable(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $this->post('/portal/modules/'.$module->id.'/reviews', ['request_key' => (string) Str::uuid(), 'title' => 'Operating inputs', 'period_start' => '2026-12-01', 'period_end' => '2026-12-26', 'planned_on' => '2026-12-26', 'timezone' => 'Asia/Karachi', 'chair_user_id' => $owner->id, 'chair_role' => 'Director', 'authority_basis' => 'Synthetic management mandate.', 'reason' => 'Capture current operating cases.'])->assertRedirect()->assertSessionHasNoErrors();
        $review = ManagementReview::latest('id')->firstOrFail();
        $this->assertSame('active', $review->snapshot['operations']['references'][0]['effective_status']);
        $this->assertTrue($review->snapshot['operations']['references'][0]['exception_effective']);
        $frozen = $review->snapshot;
        $this->post($this->url($module, $case).'/withdraw', $this->token($case))->assertRedirect();
        $this->assertSame($frozen, $review->fresh()->snapshot);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk()->assertSee('Captured incidents, changes and exceptions')->assertSee('Synthetic exceptions case');
        unset($frozen['operations']);
        $review->update(['snapshot' => $frozen]);
        $this->get('/portal/modules/'.$module->id.'/reviews/'.$review->id)->assertOk();
    }

    public function test_snapshots_are_byte_bounded_and_exports_retain_old_operative_request(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $source = $case->fresh()->approvedRequest;
        for ($n = 2; $n <= 104; $n++) {
            $r = $source->replicate();
            $r->fill(['number' => $n, 'phase' => 'result'])->save();
        }
        $case->update(['latest_revision_id' => $r->id]);
        $this->get($this->url($module, $case).'/snapshot')->assertOk()->assertJsonCount(100, 'revisions')->assertJsonPath('coverage.revisions.truncated', true)->assertJsonPath('approved_request.id', $source->id);
        $snapshot = app(OperationSnapshot::class)->capture($module);
        $this->assertLessThanOrEqual(65536, strlen(json_encode($snapshot['operations'])));
        $this->assertTrue($snapshot['operations']['details_summarised']);
    }

    public function test_exact_searches_reach_people_beyond_first_hundred_and_scalar_recovery_is_safe(): void
    {
        [$client, $owner, $module] = $this->workspace();
        for ($n = 0; $n < 101; $n++) {
            $this->person($client);
        }
        $last = $this->person($client, 'account_owner');
        $last->update(['name' => 'Exact late operator']);
        $url = '/portal/modules/'.$module->id.'/operations/changes';
        $this->get($url.'?owner_search=%23'.$last->id.'&authority_search=%23'.$last->id)->assertOk()->assertSee('Exact late operator');
        $this->from($url)->post($url, $this->requestData($owner, 'changes', ['title' => ['bad'], 'authority_user_id' => ['bad']]))->assertSessionHasErrors();
        $this->get($url)->assertOk();
        $this->get($url.'?owner_search[]=bad')->assertStatus(422);
    }

    public function test_source_change_needs_request_rebase_and_actual_source_change_explanation(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $activation = $module->currentActivation->replicate();
        $activation->number = 2;
        $activation->save();
        $module->update(['current_activation_id' => $activation->id]);
        $this->post($this->url($module, $case).'/save_result', [...$this->actual('incidents'), ...$this->token($case)])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('source_change_basis');
        $this->submitActual($module, $case, ['source_change_basis' => 'Reviewed the changed scope while retaining actual incident history.']);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('closed', $case->fresh()->status);
    }

    public function test_uploaded_evidence_is_rechecked_on_approval_and_visible_in_exact_result(): void
    {
        Storage::fake('private');
        [$client, $owner, $module] = $this->workspace();
        $this->retention($client, $owner);
        $evidence = $this->upload($module);
        $this->approveEvidence($module, $evidence);
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['evidence_revision_id' => $evidence->fresh()->approved_revision_id]);
        $this->get($this->url($module, $case).'?revisions_page=2')->assertOk()->assertSee('Optional exact approved Evidence library revision #ID')->assertSee((string) $evidence->approved_revision_id);
        $evidence->refresh()->update(['approved_revision_id' => null]);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertSessionHasNoErrors()->assertStatus(409);
        $this->assertSame('result_review', $case->fresh()->status);
    }

    public function test_reminders_deduplicate_and_followup_completion_preserves_original_failed_outcome(): void
    {
        Mail::fake();
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes');
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['outcome' => 'failed', 'followup_action' => 'Correct and retest the failed synthetic change.', 'followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-31']);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $task = ComplianceTask::whereNotNull('operational_revision_id')->firstOrFail();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertSame(1, DB::table('compliance_task_reminders')->where('task_id', $task->id)->count());
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/submit', ['version' => $task->version, 'reason' => 'Complete actual improvement.', 'confirm' => 1, 'performed_on' => '2026-12-26', 'result' => 'Retested the corrected synthetic change.', 'evidence_reference' => 'Synthetic retest OP-2.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/portal/modules/'.$module->id.'/tasks/'.$task->id.'/approve', ['version' => $task->fresh()->version, 'submission_hash' => $task->fresh()->submission_hash, 'confirm' => 1, 'reason' => 'Reviewed actual follow-up result.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('failed', $case->fresh()->closedRevision->data['fields']['outcome']);
    }

    public function test_reopening_closed_exception_cannot_reactivate_permission_and_unapproved_requests_cancel_with_history(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect();
        $this->post($this->url($module, $case).'/reopen', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($case->fresh()->exceptionEffective());
        $this->post($this->url($module, $case).'/cancel', $this->token($case))->assertStatus(409);
        $draft = $this->makeCase($module, $owner);
        $this->post($this->url($module, $draft).'/cancel', $this->token($draft))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $draft->fresh()->status);
        $this->assertCount(1, $draft->revisions);
    }

    public function test_reopened_work_requires_a_new_actual_revision_before_reapproval(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect();
        $this->post($this->url($module, $case).'/reopen', $this->token($case))->assertRedirect();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertStatus(409);
        $this->submitActual($module, $case, ['observations' => 'New actual observation after reopening.']);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_pending_actual_result_notifies_reviewers_and_return_reopens_source_task(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $task = ComplianceTask::where('operational_case_id', $case->id)->firstOrFail();
        $this->assertSame('in_review', $task->status);
        $this->artisan('compliance:run-tasks')->assertSuccessful();
        $this->assertTrue(DB::table('compliance_task_reminders')->where('task_id', $task->id)->where('stage', 'like', 'review_%')->exists());
        $this->post($this->url($module, $case).'/return', $this->token($case))->assertRedirect();
        $this->assertSame('open', $task->fresh()->status);
    }

    public function test_exception_end_date_cannot_precede_approval(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $this->post($this->url($module, $case).'/save_result', [...$this->actual('exceptions', ['performed_on' => '2026-12-25']), ...$this->token($case)])->assertRedirect();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('performed_on');
    }

    public function test_integrity_tampering_disables_exception_permission(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $data = $case->fresh()->approvedRequest->data;
        $data['fields']['expires_on'] = '2030-01-01';
        $this->assertSame(1, DB::table('operational_revisions')->where('id', $case->approved_request_id)->update(['data' => json_encode($data)]));
        $this->assertFalse($case->fresh()->exceptionEffective());
    }

    public function test_creation_is_idempotent_and_named_authority_eligibility_is_rechecked(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $authority = $this->person($client, 'account_owner');
        $data = $this->requestData($owner, 'exceptions', ['authority_user_id' => $authority->id]);
        $url = '/portal/modules/'.$module->id.'/operations/exceptions';
        $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('operational_cases', 1);
        $this->post($url, [...$data, 'title' => 'Different same-key request'])->assertStatus(409);
        $case = OperationalCase::firstOrFail();
        $this->actingAs($authority, 'client');
        $this->publishRequest($module, $case);
        $authority->update(['is_active' => false]);
        $this->assertFalse($case->fresh()->exceptionEffective());
    }

    public function test_changed_exception_authority_or_mandate_never_restores_permission_without_new_review(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $replacement = $this->person($client, 'account_owner');
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $owner->update(['is_active' => false]);
        $this->assertFalse($case->fresh()->exceptionEffective());
        $this->actingAs($replacement, 'client')->post($this->url($module, $case).'/reassign', [...$this->token($case), 'owner_user_id' => $replacement->id, 'authority_user_id' => $replacement->id, 'authority_role' => 'Replacement risk authority', 'authority_basis' => 'Replacement mandate without a new exact risk decision.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse($case->fresh()->exceptionEffective());
        $this->assertSame('authority_changed', $case->fresh()->effectiveStatus());
    }

    public function test_exception_owner_only_reassignment_preserves_reviewed_mandate_but_basis_change_does_not(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $replacement = $this->person($client);
        $case = $this->makeCase($module, $owner, 'exceptions');
        $this->publishRequest($module, $case);
        $assignment = ['owner_user_id' => $replacement->id, 'authority_user_id' => $owner->id, 'authority_role' => $case->authority_role, 'authority_basis' => $case->authority_basis];
        $this->post($this->url($module, $case).'/reassign', [...$this->token($case), ...$assignment])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($case->fresh()->exceptionEffective());
        $this->post($this->url($module, $case).'/reassign', [...$this->token($case), ...$assignment, 'authority_basis' => 'A different unreviewed mandate.'])->assertRedirect();
        $this->assertFalse($case->fresh()->exceptionEffective());
    }

    public function test_retrospective_change_cannot_be_future_or_close_before_its_recorded_actual_date(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes', ['change_mode' => 'retrospective', 'planned_on' => '2026-12-27', 'emergency_basis' => 'Emergency action already performed.']);
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('planned_on');
    }

    public function test_retrospective_actual_result_cannot_predate_the_recorded_change(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes', ['change_mode' => 'retrospective', 'planned_on' => '2026-12-25', 'emergency_basis' => 'Emergency action already performed.']);
        $this->publishRequest($module, $case);
        $this->post($this->url($module, $case).'/save_result', [...$this->actual('changes', ['performed_on' => '2026-12-24']), ...$this->token($case)])->assertRedirect();
        $this->post($this->url($module, $case).'/submit', $this->token($case))->assertSessionHasErrors('performed_on');
    }

    public function test_zero_string_action_cannot_silently_drop_a_required_followup(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner, 'changes');
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['outcome' => 'failed', 'followup_action' => '0', 'followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-31']);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, ComplianceTask::where('operational_revision_id', $case->fresh()->closed_revision_id)->count());
    }

    public function test_actual_revision_normalises_conflicting_no_action_basis_before_hashing(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case, ['followup_action' => 'Complete this actual improvement.', 'followup_owner_user_id' => $owner->id, 'followup_due_date' => '2026-12-31', 'no_followup_basis' => 'Contradictory no-action narrative.']);
        $this->assertArrayNotHasKey('no_followup_basis', $case->fresh()->latestRevision->data['fields']);
    }

    public function test_exports_pin_actual_approval_decisions_beyond_bounded_history(): void
    {
        [, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect();
        $requestDecision = $case->decisions()->where('revision_id', $case->fresh()->approved_request_id)->where('action', 'approve')->firstOrFail();
        $closureDecision = $case->decisions()->where('revision_id', $case->refresh()->closed_revision_id)->where('action', 'approve')->firstOrFail();
        for ($n = 0; $n < 205; $n++) {
            $later = $closureDecision->replicate();
            $later->action = 'reassign';
            $later->save();
        }
        $this->get($this->url($module, $case).'/snapshot')->assertOk()->assertJsonCount(200, 'decisions')->assertJsonPath('approved_request_decision.id', $requestDecision->id)->assertJsonPath('approved_closure_decision.id', $closureDecision->id)->assertJsonPath('approved_closure_decision.actor_id', $owner->id);
    }

    public function test_intermediate_reassigned_mandates_are_readable_in_portal_history(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $interim = $this->person($client, 'account_owner');
        $last = $this->person($client, 'account_owner');
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        foreach ([[$interim, 'INTERIM-DECISION-BASIS-ONLY'], [$last, 'Current replacement mandate']] as [$authority, $basis]) {
            $this->post($this->url($module, $case).'/reassign', [...$this->token($case), 'owner_user_id' => $authority->id, 'authority_user_id' => $authority->id, 'authority_role' => 'Interim operational authority', 'authority_basis' => $basis])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->get($this->url($module, $case))->assertOk()->assertSee('Recorded decision assignment')->assertSee('INTERIM-DECISION-BASIS-ONLY');
    }

    private function linkedRisk($module, $owner)
    {
        $this->method($module, $owner->id);

        return $this->risk($module, $owner->id, $this->asset($module, $owner->id))->fresh();
    }

    private function replaceRisk($risk): void
    {
        $revision = $risk->approvedRevision->replicate();
        $data = $revision->data;
        $data['fields']['scenario'] = 'Changed reviewed synthetic risk scenario.';
        $revision->fill(['number' => $risk->revisions()->max('number') + 1, 'data' => $data, 'content_hash' => app(RegisterGuard::class)->hash($data)])->save();
        $risk->update(['latest_revision_id' => $revision->id, 'approved_revision_id' => $revision->id]);
    }

    public function test_reassigning_open_request_cannot_silently_refresh_a_changed_linked_risk(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $risk = $this->linkedRisk($module, $owner);
        $replacement = $this->person($client);
        $case = $this->makeCase($module, $owner, 'incidents', ['risk_id' => $risk->id]);
        $old = $case->latestRevision->risk_revision_id;
        $this->replaceRisk($risk);
        $this->post($this->url($module, $case).'/reassign', [...$this->token($case), 'owner_user_id' => $replacement->id, 'authority_user_id' => $owner->id, 'authority_role' => $case->authority_role, 'authority_basis' => $case->authority_basis])->assertStatus(409);
        $this->assertSame($old, $case->fresh()->latestRevision->risk_revision_id);
    }

    public function test_linked_risk_change_blocks_pending_approval_and_disables_existing_exception(): void
    {
        [, $owner, $module] = $this->workspace();
        $risk = $this->linkedRisk($module, $owner);
        $active = $this->makeCase($module, $owner, 'exceptions', ['risk_id' => $risk->id]);
        $this->publishRequest($module, $active);
        $pending = $this->makeCase($module, $owner, 'exceptions', ['risk_id' => $risk->id]);
        $this->post($this->url($module, $pending).'/submit', $this->token($pending))->assertRedirect();
        $this->replaceRisk($risk);
        $this->post($this->url($module, $pending).'/approve', $this->token($pending))->assertStatus(409);
        $this->assertFalse($active->fresh()->exceptionEffective());
    }

    public function test_stale_risk_dependency_and_ineligible_risk_owner_block_submission_and_effectiveness(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $risk = $this->linkedRisk($module, $owner);
        $active = $this->makeCase($module, $owner, 'exceptions', ['risk_id' => $risk->id]);
        $this->publishRequest($module, $active);
        $pending = $this->makeCase($module, $owner, 'incidents', ['risk_id' => $risk->id]);
        $dependency = $risk->approvedRevision->data['dependencies'][0];
        $asset = IsmsRecord::findOrFail($dependency['record_id']);
        $asset->update(['approved_revision_id' => null]);
        $this->post($this->url($module, $pending).'/submit', $this->token($pending))->assertStatus(409);
        $this->assertFalse($active->fresh()->exceptionEffective());
        $asset->update(['approved_revision_id' => $dependency['revision_id']]);
        $riskOwner = $this->person($client);
        $data = $risk->approvedRevision->data;
        $data['fields']['owner_user_id'] = $riskOwner->id;
        $replacement = $risk->approvedRevision->replicate();
        $replacement->fill(['number' => 2, 'data' => $data, 'content_hash' => app(RegisterGuard::class)->hash($data)])->save();
        $risk->update(['approved_revision_id' => $replacement->id]);
        $case = $this->makeCase($module, $owner, 'exceptions', ['risk_id' => $risk->id]);
        $this->publishRequest($module, $case);
        $riskOwner->update(['is_active' => false]);
        $this->assertFalse($case->fresh()->exceptionEffective());
    }

    public function test_reopened_or_reassigned_result_shows_save_step_instead_of_rejected_submit(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $case = $this->makeCase($module, $owner);
        $this->publishRequest($module, $case);
        $this->submitActual($module, $case);
        $this->post($this->url($module, $case).'/approve', $this->token($case))->assertRedirect();
        $this->post($this->url($module, $case).'/reopen', $this->token($case))->assertRedirect();
        $this->get($this->url($module, $case))->assertOk()->assertDontSee('Submit exact saved result for review')->assertSee('Save a new actual revision before submitting');
    }

    public function test_migration_roundtrip_uses_only_the_isolated_database(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            $this->assertSame('archive_laravel_testing', DB::connection()->getDatabaseName());
        }
        $migration = require database_path('migrations/2026_12_26_000017_create_operational_cases.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('operational_cases'));
        $migration->up();
        $this->assertTrue(Schema::hasColumn('compliance_tasks', 'operational_case_id'));
        $this->assertTrue(Schema::hasTable('operational_decisions'));
    }
}
