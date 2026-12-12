<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientModule;
use App\Models\CompanyProfile;
use App\Models\ComplianceModule;
use App\Models\ProgrammeDocument;
use App\Services\Compliance\Documents\DocumentWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ControlledDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function workspace(string $name = 'Controlled Services Ltd'): array
    {
        $client = Client::create(['company' => $name, 'contact_name' => 'Owner', 'email' => Str::slug($name).'@example.test', 'status' => 'active']);
        $owner = $client->clientUsers()->create(['name' => 'Amina Khan', 'email' => $client->id.'@example.test', 'password' => 'Synthetic-documents!123', 'role' => 'account_owner', 'is_active' => true]);
        $data = ['legal_name' => $name, 'trading_name' => $name, 'services' => ['Consulting'], 'sites' => ['Karachi office'], 'people' => [['name' => 'Amina Khan', 'title' => 'Managing director']], 'systems' => ['Managed cloud workspace'], 'suppliers' => ['Cloud supplier']];
        $profile = CompanyProfile::create(['client_id' => $client->id, 'draft' => $data, 'version' => 2]);
        $revision = $profile->revisions()->create(['client_id' => $client->id, 'number' => 1, 'data' => $data, 'content_hash' => hash('sha256', json_encode($data)), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $profile->update(['current_revision_id' => $revision->id]);
        $module = ClientModule::create(['client_id' => $client->id, 'compliance_module_id' => ComplianceModule::where('code', 'iso27001')->value('id'), 'module_release' => '1.0', 'access_status' => 'granted', 'onboarding_status' => 'active', 'version' => 3]);
        $context = ['scope_statement' => 'Information security for consulting delivery.', 'boundaries' => 'Karachi office and approved remote work', 'services' => 'Consulting', 'sites' => 'Karachi and remote work', 'management_name' => 'Amina Khan', 'management_title' => 'Managing director', 'security_responsibility' => 'Operations lead', 'information_types' => 'Client and staff records', 'dependencies' => 'Managed cloud workspace', 'interested_parties' => 'Clients, staff and suppliers', 'obligations' => 'Contractual confidentiality', 'internal_issues' => 'Small team', 'external_issues' => 'Supplier disruption', 'objectives' => 'Protect client information', 'climate_relevance' => 'relevant', 'climate_rationale' => 'Power and connectivity disruption'];
        $activation = $module->activations()->create(['client_id' => $client->id, 'number' => 1, 'company_profile_revision_id' => $revision->id, 'context' => $context, 'content_hash' => hash('sha256', json_encode($context)), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $module->update(['current_activation_id' => $activation->id]);
        $this->actingAs($owner, 'client');

        return [$client, $owner, $module, $profile];
    }

    private function payload(ClientModule $module, array $keys = ['scope', 'security_policy', 'access_policy', 'supplier_policy', 'document_control', 'incident_response', 'backup_recovery', 'risk_methodology']): array
    {
        return ['request_key' => (string) Str::uuid(), 'company_revision_id' => $module->currentActivation->company_profile_revision_id, 'activation_id' => $module->current_activation_id, 'documents' => $keys, 'expected_versions' => array_fill_keys($keys, 0), 'owner' => 'Amina Khan, Managing director', 'review_months' => 12, 'risk_low_max' => 4, 'risk_medium_max' => 12, 'risk_acceptance_authority' => 'Amina Khan, Managing director', 'risk_review_months' => 6, 'incident_contact' => 'Operations lead, security@example.test', 'backup_schedule' => 'Daily encrypted backup', 'backup_retention' => '30 days as approved for this test company', 'recovery_objectives' => 'Restore critical consulting records within one business day; maximum one working day of data loss.', 'access_review_months' => 3, 'supplier_review_months' => 6, 'change_summary' => 'Prepare the initial controlled document pack.'];
    }

    private function generate(ClientModule $module, array $keys = ['scope']): ProgrammeDocument
    {
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $this->payload($module, $keys))->assertSessionHasNoErrors()->assertRedirect();

        return ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', $keys[0])->firstOrFail();
    }

    private function decision(ProgrammeDocument $document): array
    {
        $document->refresh();

        return ['version' => $document->version, 'revision_id' => $document->latest_revision_id, 'content_hash' => $document->latestRevision->content_hash, 'confirm' => '1', 'confirm_authority' => '1', 'confirm_criteria' => '1'];
    }

    private function approve(ClientModule $module, ProgrammeDocument $doc): void
    {
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertSessionHasNoErrors()->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $this->decision($doc))->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_pack_is_tailored_only_to_approved_sources_and_generates_no_approvals(): void
    {
        [$client, , $module, $profile] = $this->workspace();
        $profile->update(['draft' => ['legal_name' => 'UNAPPROVED PRIVATE NAME'], 'version' => 3]);
        $module->update(['draft' => ['scope_statement' => 'UNAPPROVED SCOPE'], 'onboarding_status' => 'draft']);
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $this->payload($module))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('programme_documents', 8);
        $this->assertDatabaseCount('programme_document_approvals', 0);
        $scope = ProgrammeDocument::where('template_code', 'scope')->firstOrFail();
        $this->assertStringContainsString($client->company, $scope->latestRevision->body);
        $this->assertStringNotContainsString('UNAPPROVED', $scope->latestRevision->body);
        $this->get('/portal/modules/'.$module->id.'/documents/'.$scope->id)->assertOk()->assertSee('Version history')->assertSee('Change log')->assertSee('Information security for consulting delivery.');
    }

    public function test_missing_approved_context_and_stale_generation_inputs_are_rejected(): void
    {
        [, , $module] = $this->workspace();
        $payload = $this->payload($module);
        $module->update(['current_activation_id' => null]);
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $payload)->assertStatus(409);
        $this->assertDatabaseCount('programme_documents', 0);
    }

    public function test_risk_parameters_and_operational_details_must_be_explicit(): void
    {
        [, , $module] = $this->workspace();
        $data = $this->payload($module);
        unset($data['backup_retention'], $data['incident_contact']);
        $data['risk_medium_max'] = 3;
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $data)->assertSessionHasErrors(['backup_retention', 'incident_contact', 'risk_medium_max']);
        $this->assertDatabaseCount('programme_documents', 0);
    }

    public function test_draft_edit_submit_approve_and_real_change_history(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $first = $doc->latestRevision;
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => $doc->version, 'body' => $first->body."\nAdditional approved service boundary to review.", 'change_summary' => 'Clarify service boundary.'])->assertRedirect();
        $doc->refresh();
        $this->assertSame(2, $doc->revisions()->count());
        $this->approve($module, $doc);
        $this->assertSame('approved', $doc->fresh()->status);
        $this->assertSame($first->body, $first->fresh()->body);
        $this->assertDatabaseHas('programme_document_events', ['document_id' => $doc->id, 'action' => 'edited', 'reason' => 'Clarify service boundary.']);
        $this->assertDatabaseHas('programme_document_approvals', ['revision_id' => $doc->fresh()->approved_revision_id, 'approved_by_name' => 'Amina Khan']);
        $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id)->assertSee('Clarify service boundary.')->assertSee('Additional approved service boundary to review.');
    }

    public function test_review_without_change_records_a_review_without_a_new_revision(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->approve($module, $doc);
        $count = $doc->revisions()->count();
        $this->travel(2)->months();
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/review', [...$this->decision($doc), 'reason' => 'Confirmed scope remains accurate.'])->assertRedirect();
        $this->assertSame($count, $doc->revisions()->count());
        $this->assertDatabaseHas('programme_document_events', ['document_id' => $doc->id, 'action' => 'reviewed_without_change', 'reason' => 'Confirmed scope remains accurate.']);
        $this->assertTrue($doc->fresh()->review_due_at->isAfter(now()->addMonths(11)));
    }

    public function test_new_draft_retains_the_approved_release_and_stale_edits_fail(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->approve($module, $doc);
        $doc->refresh();
        $approved = $doc->approved_revision_id;
        $old = $doc->version;
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => $old, 'body' => $doc->latestRevision->body."\nProposed change.", 'change_summary' => 'Propose a scope clarification.'])->assertRedirect();
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => $old, 'body' => 'Old tab replacement', 'change_summary' => 'Stale tab'])->assertStatus(409);
        $this->assertSame($approved, $doc->fresh()->approved_revision_id);
        $this->assertSame('draft', $doc->fresh()->status);
    }

    public function test_changed_approved_company_source_blocks_document_approval(): void
    {
        [$client, $owner, $module, $profile] = $this->workspace();
        $doc = $this->generate($module);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertRedirect();
        $revision = $profile->revisions()->create(['client_id' => $client->id, 'number' => 2, 'data' => $profile->draft, 'content_hash' => str_repeat('a', 64), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $profile->update(['current_revision_id' => $revision->id]);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $this->decision($doc))->assertStatus(409);
        $this->assertDatabaseCount('programme_document_approvals', 0);
        $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id)->assertSee('Source baseline changed');
    }

    public function test_members_prepare_but_only_named_approvers_can_approve(): void
    {
        [$client, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $manager = $client->clientUsers()->create(['name' => 'Document Manager', 'email' => 'manager@example.test', 'password' => 'Synthetic!123', 'role' => 'member', 'is_active' => true]);
        $module->members()->create(['client_user_id' => $manager->id, 'role' => 'manager']);
        $this->actingAs($manager, 'client')->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $this->decision($doc))->assertForbidden();
        $module->members()->where('client_user_id', $manager->id)->update(['role' => 'approver']);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $this->decision($doc))->assertRedirect();
        $this->assertDatabaseHas('programme_document_approvals', ['approved_by_name' => 'Document Manager']);
    }

    public function test_foreign_documents_and_revision_downloads_do_not_leak(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        [, , $other] = $this->workspace('Other Tenant Ltd');
        $this->get('/portal/modules/'.$other->id.'/documents/'.$doc->id)->assertNotFound();
        $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id)->assertNotFound();
        $this->get('/portal/modules/'.$other->id.'/documents/'.$doc->id.'/revisions/'.$doc->latest_revision_id.'/download')->assertNotFound();
    }

    public function test_suspended_modules_are_read_only_and_blocked_modules_are_hidden(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $module->update(['access_status' => 'suspended']);
        $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id)->assertOk();
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 1, 'body' => 'Forbidden', 'change_summary' => 'No'])->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id)->assertNotFound();
    }

    public function test_repeated_generation_is_idempotent_and_replacement_needs_consent(): void
    {
        [, , $module] = $this->workspace();
        $data = $this->payload($module, ['scope']);
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $data)->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $data)->assertRedirect();
        $this->assertDatabaseCount('programme_document_revisions', 1);
        $fresh = $this->payload($module, ['scope']);
        $fresh['expected_versions']['scope'] = 1;
        $fresh['review_months'] = 6;
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $fresh)->assertSessionHasErrors('confirm_replace');
        $this->post('/portal/modules/'.$module->id.'/documents/generate', [...$fresh, 'confirm_replace' => '1'])->assertRedirect();
        $this->assertDatabaseCount('programme_document_revisions', 2);
    }

    public function test_placeholders_and_missing_authority_cannot_be_approved(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 1, 'body' => 'Scope: [[confirm boundary]] TODO', 'change_summary' => 'Questions remain.'])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertSessionHasErrors('body');
        $this->assertSame('draft', $doc->fresh()->status);
    }

    public function test_return_for_changes_preserves_submitted_revision_and_records_reason(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertRedirect();
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 2, 'body' => 'Cannot edit while in review', 'change_summary' => 'Invalid'])->assertStatus(409);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/return', [...$this->decision($doc), 'reason' => 'Clarify the boundary before approval.'])->assertRedirect();
        $this->assertSame(1, $doc->revisions()->count());
        $this->assertDatabaseHas('programme_document_events', ['document_id' => $doc->id, 'action' => 'returned', 'reason' => 'Clarify the boundary before approval.']);
    }

    public function test_exports_are_private_exact_revisions_and_markup_is_escaped(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 1, 'body' => '<script>alert(1)</script> Reviewed scope.', 'change_summary' => 'Markup stays plain text.'])->assertRedirect();
        $doc->refresh();
        $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $response = $this->get('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/revisions/'.$doc->latest_revision_id.'/download');
        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString('DRAFT', $response->streamedContent());
    }

    public function test_repeated_lines_and_reordering_have_truthful_change_logs(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 1, 'body' => "Repeated line\nRepeated line\nFinal line", 'change_summary' => 'Prepare repeated content.'])->assertRedirect();
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 2, 'body' => "Repeated line\nFinal line", 'change_summary' => 'Remove one repeated line.'])->assertRedirect();
        $event = DB::table('programme_document_events')->where('document_id', $doc->id)->where('reason', 'Remove one repeated line.')->first();
        $this->assertSame(['Repeated line'], json_decode($event->changes, true)['removed']);
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 3, 'body' => "Final line\nRepeated line", 'change_summary' => 'Reorder the same lines.'])->assertRedirect();
        $event = DB::table('programme_document_events')->where('document_id', $doc->id)->where('reason', 'Reorder the same lines.')->first();
        $this->assertTrue(json_decode($event->changes, true)['reordered']);
    }

    public function test_unchanged_regeneration_creates_no_fake_revision_or_review(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->approve($module, $doc);
        $data = $this->payload($module, ['scope']);
        $data['expected_versions']['scope'] = $doc->fresh()->version;
        $data['confirm_replace'] = '1';
        $data['risk_low_max'] = 2; // Not an input to scope; must not fabricate a scope revision.
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $data)->assertRedirect();
        $this->assertSame(1, $doc->revisions()->count());
        $this->assertSame('approved', $doc->fresh()->status);
        $this->assertDatabaseMissing('programme_document_events', ['document_id' => $doc->id, 'action' => 'reviewed_without_change']);
    }

    public function test_approval_requires_authority_and_exact_hash_and_risk_criteria(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module, ['risk_methodology']);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertRedirect();
        $data = $this->decision($doc);
        unset($data['confirm_authority'],$data['confirm_criteria']);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $data)->assertSessionHasErrors(['confirm_authority', 'confirm_criteria']);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', [...$this->decision($doc), 'content_hash' => str_repeat('0', 64)])->assertStatus(409);
        $this->assertDatabaseCount('programme_document_approvals', 0);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $this->decision($doc))->assertRedirect();
        $this->assertDatabaseCount('programme_document_approvals', 1);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/approve', $data)->assertSessionHasErrors();
    }

    public function test_validation_recovery_preserves_old_version_and_hides_submit(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 1, 'body' => $doc->latestRevision->body."\nNewer saved change.", 'change_summary' => 'Newer tab save.'])->assertRedirect();
        $url = '/portal/modules/'.$module->id.'/documents/'.$doc->id;
        $this->from($url)->patch($url, ['version' => 1, 'body' => 'Unsaved old tab input', 'change_summary' => ''])->assertSessionHasErrors('change_summary');
        $this->get($url)->assertOk()->assertSee('name="version" value="1"', false)->assertSee('Unsaved old tab input')->assertSee('Newer saved change.')->assertDontSee('Submit for document approval');
        $this->patch($url, ['version' => 1, 'body' => 'Unsaved old tab input', 'change_summary' => 'Retry old tab.'])->assertStatus(409);
    }

    public function test_document_revisions_and_approvals_cannot_be_edited_in_place(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->approve($module, $doc);
        $revision = $doc->fresh()->latestRevision;
        try {
            $revision->update(['body' => 'Tampered']);
            $this->fail('Revision updated in place.');
        } catch (\LogicException) {
        }
        try {
            $revision->approval->update(['approved_by_name' => 'Tampered']);
            $this->fail('Approval updated in place.');
        } catch (\LogicException) {
        }
        $this->assertStringNotContainsString('Tampered', $revision->fresh()->body);
    }

    public function test_generation_rejects_foreign_and_read_only_actors_before_form_validation(): void
    {
        [, , $private] = $this->workspace();
        [$client, , $module] = $this->workspace('Other Owner Ltd');
        $this->post('/portal/modules/'.$private->id.'/documents/generate', [])->assertNotFound();
        $viewer = $client->clientUsers()->create(['name' => 'Viewer', 'email' => 'viewer-docs@example.test', 'password' => 'Synthetic!123', 'role' => 'viewer', 'is_active' => true]);
        $this->actingAs($viewer, 'client')->post('/portal/modules/'.$module->id.'/documents/generate', [])->assertForbidden();
    }

    public function test_actor_is_reloaded_before_a_waiting_approval_can_commit(): void
    {
        [, $owner, $module] = $this->workspace();
        $doc = $this->generate($module);
        $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/submit', $this->decision($doc))->assertRedirect();
        DB::table('client_users')->where('id', $owner->id)->update(['is_active' => false]);
        try {
            app(DocumentWorkflow::class)->decide($doc, $owner, $this->decision($doc), 'approved');
        } catch (HttpException $e) {
            $this->assertContains($e->getStatusCode(), [403, 404]);
        }
        $this->assertDatabaseCount('programme_document_approvals', 0);
    }

    public function test_review_interval_is_revision_metadata_visible_at_approval_and_export(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $body = str_replace('Review interval: 12 months', 'Review interval: 3 months', $doc->latestRevision->body);
        $url = '/portal/modules/'.$module->id.'/documents/'.$doc->id;
        $this->patch($url, ['version' => 1, 'body' => $body, 'review_months' => 3, 'change_summary' => 'Adopt quarterly document review.'])->assertSessionHasNoErrors()->assertRedirect();
        $this->approve($module, $doc);
        $doc->refresh();
        $this->assertSame(3, $doc->latestRevision->settings['review_months']);
        $this->assertSame(now()->addMonthsNoOverflow(3)->toDateString(), $doc->review_due_at->toDateString());
        $event = DB::table('programme_document_events')->where('document_id', $doc->id)->where('action', 'approved')->first();
        $this->assertSame($doc->review_due_at->toIso8601String(), json_decode($event->changes, true)['review_due_at']);
        $response = $this->get($url.'/revisions/'.$doc->latest_revision_id.'/download');
        $this->assertStringContainsString('Authoritative review interval: 3 months', $response->streamedContent());
    }

    public function test_unresolved_source_values_and_labelled_draft_placeholders_block_publication(): void
    {
        [, , $module] = $this->workspace();
        $context = $module->currentActivation->context;
        $context['objectives'] = 'unknown';
        DB::table('module_activations')->where('id', $module->current_activation_id)->update(['context' => json_encode($context)]);
        $this->post('/portal/modules/'.$module->id.'/documents/generate', $this->payload($module, ['security_policy']))->assertSessionHasErrors('sources');
        $this->assertDatabaseCount('programme_documents', 0);
        $context['objectives'] = 'Protect client records';
        DB::table('module_activations')->where('id', $module->current_activation_id)->update(['context' => json_encode($context)]);
        $doc = $this->generate($module);
        $url = '/portal/modules/'.$module->id.'/documents/'.$doc->id;
        $this->patch($url, ['version' => 1, 'body' => $doc->latestRevision->body."\nObligations: not determined", 'change_summary' => 'Resolve this outstanding question.'])->assertRedirect();
        $this->post($url.'/submit', $this->decision($doc))->assertSessionHasErrors('body');
    }

    public function test_large_generated_scope_remains_editable_without_deleting_source_information(): void
    {
        [, , $module] = $this->workspace();
        $context = $module->currentActivation->context;
        foreach (['scope_statement', 'boundaries', 'services', 'sites', 'information_types', 'dependencies', 'interested_parties', 'obligations', 'internal_issues', 'external_issues', 'climate_rationale', 'security_responsibility'] as $key) {
            $context[$key] = str_repeat('Approved context detail. ', 205);
        }
        DB::table('module_activations')->where('id', $module->current_activation_id)->update(['context' => json_encode($context)]);
        $doc = $this->generate($module);
        $body = $doc->latestRevision->body."\nMinor clarification retained with the full source.";
        $this->assertGreaterThan(60000, strlen($body));
        $this->patch('/portal/modules/'.$module->id.'/documents/'.$doc->id, ['version' => 1, 'body' => $body, 'change_summary' => 'Minor clarification in the full-length scope.'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(trim($body), $doc->fresh()->latestRevision->body);
    }

    public function test_windows_line_endings_do_not_fabricate_a_revision_and_mixed_reorders_are_logged(): void
    {
        [, , $module] = $this->workspace();
        $context = $module->currentActivation->context;
        $context['sites'] = "Karachi\r\nRemote work";
        DB::table('module_activations')->where('id', $module->current_activation_id)->update(['context' => json_encode($context)]);
        $doc = $this->generate($module);
        $url = '/portal/modules/'.$module->id.'/documents/'.$doc->id;
        $this->patch($url, ['version' => 1, 'body' => $doc->latestRevision->body, 'change_summary' => 'No actual change.'])->assertSessionHasErrors('body');
        $this->assertSame(1, $doc->revisions()->count());
        $this->patch($url, ['version' => 1, 'body' => "First\nSecond\nThird", 'change_summary' => 'Prepare ordered paragraphs.'])->assertRedirect();
        $this->patch($url, ['version' => 2, 'body' => "Third\nFirst\nSecond\nAdded", 'change_summary' => 'Reorder and add a paragraph.'])->assertRedirect();
        $event = DB::table('programme_document_events')->where('document_id', $doc->id)->where('reason', 'Reorder and add a paragraph.')->first();
        $this->assertTrue(json_decode($event->changes, true)['reordered']);
    }

    public function test_invalid_return_recovers_the_return_form_and_review_due_history_is_retained(): void
    {
        [, , $module] = $this->workspace();
        $doc = $this->generate($module);
        $url = '/portal/modules/'.$module->id.'/documents/'.$doc->id;
        $this->post($url.'/submit', $this->decision($doc))->assertRedirect();
        $this->from($url)->post($url.'/return', [...$this->decision($doc), 'reason' => '   '])->assertSessionHasErrors('reason');
        $this->get($url)->assertOk()->assertSee('Return document for changes');
        $this->post($url.'/approve', $this->decision($doc))->assertRedirect();
        $doc->refresh();
        $firstDue = $doc->review_due_at->toIso8601String();
        $this->travel(2)->months();
        $this->post($url.'/review', [...$this->decision($doc), 'reason' => 'Confirmed during scheduled review.'])->assertRedirect();
        $events = DB::table('programme_document_events')->where('document_id', $doc->id)->whereIn('action', ['approved', 'reviewed_without_change'])->orderBy('id')->get();
        $this->assertSame($firstDue, json_decode($events[0]->changes, true)['review_due_at']);
        $this->assertSame($doc->fresh()->review_due_at->toIso8601String(), json_decode($events[1]->changes, true)['review_due_at']);
    }

    public function test_legacy_file_download_names_remain_distinct_from_controlled_exports(): void
    {
        $this->assertSame('/portal/documents/42/download', route('portal.documents.download', 42, false));
        $this->assertSame('/portal/modules/1/documents/2/revisions/3/download', route('portal.controlled-documents.download', [1, 2, 3], false));
    }
}
