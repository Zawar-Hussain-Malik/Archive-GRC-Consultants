<?php

namespace Tests\Feature;

use App\Models\ComplianceAuditRun;
use App\Models\ComplianceFinding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class ComplianceAuditsTest extends TestCase
{
    use IsmsWorkspace { setUp as workspaceSetUp; }
    use RefreshDatabase;

    protected function setUp(): void
    {
        $this->workspaceSetUp();
        $this->travelTo(Carbon::parse('2026-12-23 12:00:00', 'UTC'));
    }

    private function person($client, string $role = 'member')
    {
        return $client->clientUsers()->create(['name' => 'Auditor <sample>', 'email' => Str::uuid().'@example.test', 'password' => 'Synthetic-audit!123', 'role' => $role, 'is_active' => true]);
    }

    private function auditData($owner, $auditor, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'title' => 'December internal audit', 'scope' => 'Consulting access management', 'criteria' => 'Approved access procedure AP-01', 'planned_on' => '2026-12-23', 'auditor_user_id' => $auditor->id, 'auditee_user_id' => $owner->id, 'independence_basis' => 'Trained internal auditor, independent of access administration.', 'reason' => 'Plan the actual audit cycle.', ...$extra];
    }

    private function audit($module, $owner, $auditor): ComplianceAuditRun
    {
        $this->post('/portal/modules/'.$module->id.'/audits', $this->auditData($owner, $auditor))->assertSessionHasNoErrors()->assertRedirect();

        return ComplianceAuditRun::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function token($record, array $extra = []): array
    {
        $record->refresh();

        return ['version' => $record->version, 'content_hash' => $record->content_hash, 'confirm' => 1, 'reason' => 'Reviewed the exact saved record.', ...$extra];
    }

    private function auditUrl($module, $audit): string
    {
        return '/portal/modules/'.$module->id.'/audits/'.$audit->id;
    }

    private function report($module, $audit, $auditor): void
    {
        $this->actingAs($auditor, 'client')->post($this->auditUrl($module, $audit).'/report', $this->token($audit, ['performed_on' => '2026-12-22', 'sampling' => 'Five leaver accounts sampled from the December register.', 'results' => 'One account remained enabled beyond the agreed deadline.', 'limitations' => 'Sample-based review; remote branch excluded.', 'evidence_reference' => 'Report AUD-DEC, sample sheet 1']))->assertSessionHasNoErrors()->assertRedirect();
    }

    private function findingData($owner, array $extra = []): array
    {
        return ['request_key' => (string) Str::uuid(), 'title' => 'Leaver account remained active', 'requirement' => 'AP-01 section 4: disable on leaving date', 'observation' => 'Sample account L-5 remained active after departure.', 'evidence_reference' => 'Access sample AUD-DEC row 5', 'source_reference' => 'Audit sample / manually reported issue', 'severity' => 'minor', 'owner_user_id' => $owner->id, 'due_date' => '2026-12-24', 'reason' => 'Record observed nonconformity.', ...$extra];
    }

    private function finding($module, $owner, ?ComplianceAuditRun $audit = null): ComplianceFinding
    {
        $this->post('/portal/modules/'.$module->id.'/findings', $this->findingData($owner, ['audit_id' => $audit?->id]))->assertSessionHasNoErrors()->assertRedirect();

        return ComplianceFinding::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function findingUrl($module, $finding): string
    {
        return '/portal/modules/'.$module->id.'/findings/'.$finding->id;
    }

    private function completion(): array
    {
        return ['correction' => 'Disabled account L-5 and checked its sessions.', 'root_cause' => 'HR departure message omitted the account owner.', 'corrective_action' => 'Added explicit owner routing and daily departure reconciliation.', 'completed_on' => '2026-12-23', 'verification_reference' => 'Reconciliation result REC-23'];
    }

    private function verification(): array
    {
        return ['checked_on' => '2026-12-23', 'verification_method' => 'Reperform departure reconciliation against HR list.', 'verification_result' => 'All ten departures matched and had disabled accounts.'];
    }

    public function test_audit_report_acceptance_binds_findings_and_preserves_report(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $auditor = $this->person($client);
        $audit = $this->audit($module, $owner, $auditor);
        $finding = $this->finding($module, $owner, $audit);
        $this->report($module, $audit, $auditor);
        $report = $audit->fresh()->report;
        $this->assertSame($finding->id, $report['findings'][0]['id']);
        $this->actingAs($owner, 'client')->post($this->auditUrl($module, $audit).'/accept', $this->token($audit))->assertRedirect();
        $this->assertSame('accepted', $audit->fresh()->status);
        $this->assertSame('open', $finding->fresh()->status);
        $this->assertSame($report, $audit->fresh()->report);
        $this->actingAs($auditor, 'client')->post($this->auditUrl($module, $audit).'/report', $this->token($audit))->assertStatus(409);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'internal_audit', 'subject_id' => $audit->id, 'action' => 'accept']);
    }

    public function test_named_auditor_only_and_independence_are_enforced(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/audits', $this->auditData($owner, $owner))->assertSessionHasErrors('auditor_user_id');
        $auditor = $this->person($client);
        $audit = $this->audit($module, $owner, $auditor);
        $this->post($this->auditUrl($module, $audit).'/report', $this->token($audit))->assertForbidden();
        $this->actingAs($auditor, 'client')->post($this->auditUrl($module, $audit).'/accept', $this->token($audit))->assertForbidden();
    }

    public function test_audit_creation_replay_is_idempotent_but_changed_payload_conflicts(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $data = $this->auditData($owner, $this->person($client));
        $url = '/portal/modules/'.$module->id.'/audits';
        $this->post($url, $data)->assertRedirect();
        $this->post($url, $data)->assertRedirect();
        $this->assertDatabaseCount('compliance_audit_runs', 1);
        $this->post($url, [...$data, 'scope' => 'A different scope'])->assertStatus(409);
    }

    public function test_new_finding_invalidates_stale_auditor_form_and_in_review_findings_are_frozen(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $auditor = $this->person($client);
        $audit = $this->audit($module, $owner, $auditor);
        $old = $this->token($audit);
        $this->finding($module, $owner, $audit);
        $this->actingAs($auditor, 'client')->post($this->auditUrl($module, $audit).'/report', $old)->assertStatus(409);
        $this->report($module, $audit, $auditor);
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/findings', $this->findingData($owner, ['audit_id' => $audit->id]))->assertStatus(409);
    }

    public function test_returned_audit_retains_previous_report_in_history_and_rejects_replay(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $auditor = $this->person($client);
        $audit = $this->audit($module, $owner, $auditor);
        $this->report($module, $audit, $auditor);
        $stale = $this->token($audit);
        $this->actingAs($owner, 'client')->post($this->auditUrl($module, $audit).'/return', $stale)->assertRedirect();
        $this->post($this->auditUrl($module, $audit).'/accept', $stale)->assertStatus(409);
        $this->assertSame('planned', $audit->fresh()->status);
        $this->assertStringContainsString('One account remained enabled', DB::table('isms_events')->where('subject_type', 'internal_audit')->where('subject_id', $audit->id)->where('action', 'return')->value('metadata'));
    }

    public function test_action_cannot_close_without_independent_effectiveness_decision(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reviewer = $this->person($client);
        $module->members()->create(['client_user_id' => $reviewer->id, 'role' => 'approver']);
        $finding = $this->finding($module, $owner);
        $url = $this->findingUrl($module, $finding);
        $this->post($url.'/effective', $this->token($finding, $this->verification()))->assertStatus(409);
        $this->post($url.'/submit', $this->token($finding, $this->completion()))->assertSessionHasNoErrors()->assertRedirect();
        $this->post($url.'/effective', $this->token($finding, $this->verification()))->assertForbidden();
        $stale = $this->token($finding);
        $this->actingAs($reviewer, 'client')->post($url.'/effective', $this->token($finding, $this->verification()))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('closed', $finding->fresh()->status);
        $this->post($url.'/effective', [...$stale, ...$this->verification()])->assertStatus(409);
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'corrective_action', 'subject_id' => $finding->id, 'action' => 'effective', 'actor_id' => $reviewer->id]);
    }

    public function test_only_owner_can_submit_action_and_manager_cannot_verify(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client);
        $module->members()->create(['client_user_id' => $other->id, 'role' => 'manager']);
        $finding = $this->finding($module, $owner);
        $url = $this->findingUrl($module, $finding);
        $this->actingAs($other, 'client')->post($url.'/submit', $this->token($finding, $this->completion()))->assertForbidden();
        $this->actingAs($owner, 'client')->post($url.'/submit', $this->token($finding, $this->completion()))->assertRedirect();
        $this->actingAs($other, 'client')->post($url.'/effective', $this->token($finding, $this->verification()))->assertForbidden();
    }

    public function test_ineffective_actions_and_reopening_retain_prior_cycles(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $reviewer = $this->person($client);
        $module->members()->create(['client_user_id' => $reviewer->id, 'role' => 'approver']);
        $finding = $this->finding($module, $owner);
        $url = $this->findingUrl($module, $finding);
        foreach (['ineffective', 'effective'] as $outcome) {
            $this->actingAs($owner, 'client')->post($url.'/submit', $this->token($finding, $this->completion()))->assertRedirect();
            $this->actingAs($reviewer, 'client')->post($url.'/'.$outcome, $this->token($finding, $this->verification()))->assertRedirect();
        }
        $this->post($url.'/reopen', $this->token($finding))->assertRedirect();
        $this->assertSame('open', $finding->fresh()->status);
        $this->assertNull($finding->fresh()->closed_at);
        $this->assertSame(2, DB::table('isms_events')->where('subject_type', 'corrective_action')->where('subject_id', $finding->id)->where('action', 'submit')->count());
        $this->assertStringContainsString('All ten departures', DB::table('isms_events')->where('subject_type', 'corrective_action')->where('subject_id', $finding->id)->where('action', 'effective')->value('metadata'));
    }

    public function test_unaccepted_audit_blocks_action_submission_until_accepted(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $auditor = $this->person($client);
        $audit = $this->audit($module, $owner, $auditor);
        $finding = $this->finding($module, $owner, $audit);
        $url = $this->findingUrl($module, $finding);
        $this->post($url.'/submit', $this->token($finding, $this->completion()))->assertStatus(409);
        $this->report($module, $audit, $auditor);
        $this->actingAs($owner, 'client')->post($this->auditUrl($module, $audit).'/accept', $this->token($audit))->assertRedirect();
        $this->post($url.'/submit', $this->token($finding, $this->completion()))->assertRedirect();
    }

    public function test_missing_actual_results_and_future_dates_are_rejected(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $auditor = $this->person($client));
        $this->actingAs($auditor, 'client')->post($this->auditUrl($module, $audit).'/report', $this->token($audit, ['performed_on' => '2027-01-01']))->assertSessionHasErrors(['performed_on', 'sampling', 'results', 'limitations', 'evidence_reference']);
        $this->actingAs($owner, 'client');
        $finding = $this->finding($module, $owner);
        $this->post($this->findingUrl($module, $finding).'/submit', $this->token($finding, ['completed_on' => '2027-01-01']))->assertSessionHasErrors(['completed_on', 'root_cause', 'correction', 'corrective_action', 'verification_reference']);
        $this->assertSame('open', $finding->fresh()->status);
    }

    public function test_cross_tenant_nested_objects_and_owners_are_rejected(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $this->person($client));
        $finding = $this->finding($module, $owner);
        [, $foreignOwner, $foreignModule] = $this->workspace('Other organisation');
        $this->get($this->auditUrl($foreignModule, $audit))->assertNotFound();
        $this->get($this->findingUrl($foreignModule, $finding))->assertNotFound();
        $this->get($this->auditUrl($module, $audit).'/snapshot')->assertNotFound();
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/findings', $this->findingData($foreignOwner))->assertSessionHasErrors('owner_user_id');
        $this->post('/portal/modules/'.$module->id.'/findings', $this->findingData($owner, ['audit_id' => $audit->id + 999]))->assertNotFound();
    }

    public function test_suspension_blocks_writes_and_blocked_grants_hide_reads(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $finding = $this->finding($module, $owner);
        $module->update(['access_status' => 'suspended']);
        $this->get($this->findingUrl($module, $finding))->assertOk();
        $this->post($this->findingUrl($module, $finding).'/submit', $this->token($finding, $this->completion()))->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($this->findingUrl($module, $finding))->assertNotFound();
    }

    public function test_archived_clients_and_base_viewers_cannot_write(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $finding = $this->finding($module, $owner);
        $owner->update(['role' => 'viewer']);
        $this->post($this->findingUrl($module, $finding).'/submit', $this->token($finding, $this->completion()))->assertForbidden();
        $owner->update(['role' => 'account_owner']);
        $client->update(['status' => 'archived']);
        $this->post('/portal/modules/'.$module->id.'/findings', $this->findingData($owner))->assertForbidden();
    }

    public function test_reassignment_preserves_history_and_stale_owner_cannot_submit(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $other = $this->person($client);
        $finding = $this->finding($module, $owner);
        $old = $this->token($finding);
        $url = $this->findingUrl($module, $finding);
        $this->post($url.'/reassign', [...$old, 'owner_user_id' => $other->id, 'due_date' => '2026-12-30'])->assertRedirect();
        $this->post($url.'/submit', [...$old, ...$this->completion()])->assertStatus(409);
        $this->post($url.'/submit', $this->token($finding, $this->completion()))->assertForbidden();
        $this->actingAs($other, 'client')->post($url.'/submit', $this->token($finding, $this->completion()))->assertRedirect();
        $this->assertDatabaseHas('isms_events', ['subject_type' => 'corrective_action', 'subject_id' => $finding->id, 'action' => 'reassign']);
    }

    public function test_private_snapshot_contains_exact_audit_and_no_other_tenant_records(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $this->person($client));
        $this->finding($module, $owner, $audit);
        [, $otherOwner, $otherModule] = $this->workspace('Other tenant');
        $this->finding($otherModule, $otherOwner);
        $response = $this->actingAs($owner, 'client')->get($this->auditUrl($module, $audit).'/snapshot');
        $response->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Content-Disposition', 'attachment; filename="audit-'.$audit->id.'.json"');
        $data = $response->json();
        $this->assertCount(1, $data['findings']);
        $this->assertSame($module->id, $data['audit']['client_module_id']);
        $this->assertNotEmpty($data['exported_at']);
        $this->assertSame('planned', $data['audit']['status']);
    }

    public function test_filters_and_portal_forms_render_escaped_history_and_exact_owner_search(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $auditor = $this->person($client));
        $finding = $this->finding($module, $owner);
        $finding->update(['due_date' => '2026-12-22']);
        $this->get('/portal/modules/'.$module->id.'/findings?filter=overdue')->assertOk()->assertSee('Leaver account remained active');
        $this->get('/portal/modules/'.$module->id.'/findings?filter=closed')->assertOk()->assertDontSee('Leaver account remained active');
        $this->get('/portal/modules/'.$module->id.'/audits?owner_search=%23'.$auditor->id)->assertOk()->assertSee('Auditor &lt;sample&gt;', false)->assertDontSee('Auditor <sample>', false);
        $this->get($this->auditUrl($module, $audit))->assertOk()->assertSee('December internal audit');
        $this->get($this->findingUrl($module, $finding))->assertOk()->assertSee('Root cause');
        $this->get('/portal/modules/'.$module->id)->assertOk()->assertSee('Internal audits');
    }

    public function test_named_auditor_can_record_findings_without_general_programme_edit_rights(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $auditor = $this->person($client);
        $audit = $this->audit($module, $owner, $auditor);
        $this->actingAs($auditor, 'client')->post('/portal/modules/'.$module->id.'/findings', $this->findingData($owner, ['audit_id' => $audit->id]))->assertSessionHasNoErrors()->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/findings', $this->findingData($owner))->assertForbidden();
        $this->get($this->auditUrl($module, $audit))->assertOk()->assertSee('Record an audit finding');
    }

    public function test_planned_audit_can_be_revised_and_cancelled_without_rewriting_a_submitted_report(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $auditor = $this->person($client));
        $url = $this->auditUrl($module, $audit);
        $old = $this->token($audit);
        $this->post($url.'/revise', [...$this->auditData($owner, $auditor), ...$old, 'planned_on' => '2026-12-24'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('2026-12-24', $audit->fresh()->planned_on->toDateString());
        $this->post($url.'/cancel', $old)->assertStatus(409);
        $this->post($url.'/cancel', $this->token($audit))->assertRedirect();
        $this->assertSame('cancelled', $audit->fresh()->status);
        $this->get($url)->assertOk()->assertDontSee('Submit actual audit results');
        $second = $this->audit($module, $owner, $auditor);
        $this->report($module, $second, $auditor);
        $this->actingAs($owner, 'client')->post($this->auditUrl($module, $second).'/revise', [...$this->auditData($owner, $auditor), ...$this->token($second)])->assertStatus(409);
    }

    public function test_cancelled_audit_cannot_abandon_findings(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $this->person($client));
        $this->finding($module, $owner, $audit);
        $this->post($this->auditUrl($module, $audit).'/cancel', $this->token($audit))->assertStatus(409);
        $this->assertSame('planned', $audit->fresh()->status);
    }

    public function test_verification_requires_actual_method_result_and_nonfuture_date_after_completion(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $finding = $this->finding($module, $owner);
        $url = $this->findingUrl($module, $finding);
        $this->post($url.'/submit', $this->token($finding, $this->completion()))->assertRedirect();
        $reviewer = $this->person($client);
        $module->members()->create(['client_user_id' => $reviewer->id, 'role' => 'approver']);
        $this->actingAs($reviewer, 'client');
        foreach (['2026-12-22', '2026-12-24'] as $date) {
            $this->post($url.'/effective', $this->token($finding, [...$this->verification(), 'checked_on' => $date]))->assertSessionHasErrors('checked_on');
        }
        $this->post($url.'/effective', $this->token($finding, ['checked_on' => '2026-12-23']))->assertSessionHasErrors(['verification_method', 'verification_result']);
        $this->assertSame('in_review', $finding->fresh()->status);
    }

    public function test_finding_replay_and_invalid_owner_are_rejected_without_duplicate_or_loss(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $data = $this->findingData($owner);
        $url = '/portal/modules/'.$module->id.'/findings';
        $this->post($url, $data)->assertRedirect();
        $this->post($url, $data)->assertRedirect();
        $this->post($url, [...$data, 'observation' => 'Different issue'])->assertStatus(409);
        $inactive = $this->person($client);
        $inactive->update(['is_active' => false]);
        $this->post($url, $this->findingData($inactive))->assertSessionHasErrors('owner_user_id');
        $this->assertDatabaseCount('compliance_findings', 1);
    }

    public function test_returned_finding_can_be_corrected_with_exact_history_and_audit_version_invalidation(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $audit = $this->audit($module, $owner, $auditor = $this->person($client));
        $finding = $this->finding($module, $owner, $audit);
        $this->report($module, $audit, $auditor);
        $url = $this->findingUrl($module, $finding);
        $correction = $this->token($finding, ['title' => 'Corrected finding', 'requirement' => 'AP-02 section 3', 'observation' => 'Corrected observation from sample 6.', 'evidence_reference' => 'Sample 6', 'source_reference' => 'Audit AUD-DEC', 'severity' => 'major']);
        $this->actingAs($auditor, 'client')->post($url.'/correct', $correction)->assertStatus(409);
        $this->actingAs($owner, 'client')->post($this->auditUrl($module, $audit).'/return', $this->token($audit))->assertRedirect();
        $staleAudit = $this->token($audit);
        $this->actingAs($auditor, 'client')->post($url.'/correct', $correction)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Corrected finding', $finding->fresh()->title);
        $this->assertSame('major', $finding->fresh()->severity);
        $this->assertStringContainsString('Sample account L-5', DB::table('isms_events')->where('subject_type', 'corrective_action')->where('subject_id', $finding->id)->where('action', 'correct')->value('metadata'));
        $this->post($url.'/correct', $correction)->assertStatus(409);
        $this->post($this->auditUrl($module, $audit).'/report', $staleAudit)->assertStatus(409);
        $this->get($url)->assertOk()->assertSee('Correct observed finding');
        $this->report($module, $audit, $auditor);
        $this->actingAs($owner, 'client')->post($this->auditUrl($module, $audit).'/accept', $this->token($audit))->assertRedirect();
        $this->post($url.'/correct', $this->token($finding, $correction))->assertStatus(409);
    }

    public function test_initial_audit_form_can_select_distinct_people_beyond_first_hundred_matches(): void
    {
        [$client, $owner, $module] = $this->workspace();
        $rows = [];
        for ($index = 0; $index < 102; $index++) {
            $rows[] = ['client_id' => $client->id, 'name' => 'Synthetic person '.$index, 'email' => 'person'.$index.'@example.test', 'password' => $owner->getRawOriginal('password'), 'role' => 'member', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('client_users')->insert($rows);
        $auditor = $client->clientUsers()->latest('id')->first();
        $response = $this->get('/portal/modules/'.$module->id.'/audits?auditor_search=%23'.$auditor->id.'&auditee_search=%23'.$owner->id)->assertOk();
        $html = new \DOMDocument;
        @$html->loadHTML($response->getContent());
        $xpath = new \DOMXPath($html);
        $this->assertSame(1, $xpath->query('//select[@name="auditor_user_id"]/option[@value="'.$auditor->id.'"]')->length);
        $this->assertSame(1, $xpath->query('//select[@name="auditee_user_id"]/option[@value="'.$owner->id.'"]')->length);
        $this->audit($module, $owner, $auditor);
    }
}
