<?php

namespace Tests\Feature;

use App\Http\Requests\SaveModuleActivationRequest;
use App\Models\Client;
use App\Models\ClientModule;
use App\Models\CompanyProfile;
use App\Models\ComplianceModule;
use App\Models\IsmsRecord;
use App\Models\ProgrammeDocument;
use App\Models\RiskMethod;
use App\Models\SoaEntry;
use App\Models\SoaWorkspace;
use App\Services\Compliance\Registers\RecordWorkflow;
use App\Services\Compliance\Registers\SoaWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OperatingRegistersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function workspace(string $name = 'Registers Client'): array
    {
        $client = Client::create(['company' => $name, 'contact_name' => 'Owner', 'email' => Str::slug($name).'@example.test', 'status' => 'active']);
        $owner = $client->clientUsers()->create(['name' => 'Amina Khan', 'email' => $client->id.'@example.test', 'password' => 'Synthetic-registers!123', 'role' => 'account_owner', 'is_active' => true]);
        $data = ['legal_name' => $name, 'services' => ['Consulting'], 'sites' => ['Karachi'], 'people' => [['name' => 'Amina Khan', 'title' => 'Director']]];
        $profile = CompanyProfile::create(['client_id' => $client->id, 'draft' => $data, 'version' => 2]);
        $revision = $profile->revisions()->create(['client_id' => $client->id, 'number' => 1, 'data' => $data, 'content_hash' => hash('sha256', json_encode($data)), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $profile->update(['current_revision_id' => $revision->id]);
        $module = ClientModule::create(['client_id' => $client->id, 'compliance_module_id' => ComplianceModule::where('code', 'iso27001')->value('id'), 'module_release' => '1.0', 'access_status' => 'granted', 'onboarding_status' => 'active']);
        $context = array_fill_keys(array_keys(SaveModuleActivationRequest::FIELDS), 'Reviewed consulting context');
        $context = [...$context, 'scope_statement' => 'Security of consulting services', 'management_name' => 'Amina Khan', 'management_title' => 'Director', 'climate_relevance' => 'relevant'];
        $activation = $module->activations()->create(['client_id' => $client->id, 'number' => 1, 'company_profile_revision_id' => $revision->id, 'context' => $context, 'content_hash' => hash('sha256', json_encode($context)), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $module->update(['current_activation_id' => $activation->id]);
        $this->actingAs($owner, 'client');

        return [$client, $owner, $module];
    }

    private function base(ClientModule $module): array
    {
        return ['request_key' => (string) Str::uuid(), 'company_revision_id' => $module->currentActivation->company_profile_revision_id, 'activation_id' => $module->current_activation_id, 'method_id' => RiskMethod::where('client_module_id', $module->id)->latest('number')->value('id'), 'expected_method_id' => RiskMethod::where('client_module_id', $module->id)->latest('number')->value('id') ?? 0, 'dependency_revisions' => IsmsRecord::where('client_module_id', $module->id)->whereNotNull('approved_revision_id')->pluck('approved_revision_id', 'id')->all(), 'change_reason' => 'Synthetic fixture preparation.'];
    }

    private function method(ClientModule $module, int $ownerId): RiskMethod
    {
        $this->post('/portal/modules/'.$module->id.'/documents/generate', [...$this->base($module), 'documents' => ['risk_methodology'], 'expected_versions' => ['risk_methodology' => 0], 'owner' => 'Amina Khan, Director', 'review_months' => 12, 'risk_low_max' => 4, 'risk_medium_max' => 12, 'risk_review_months' => 6, 'risk_acceptance_authority' => 'Amina Khan, Director', 'change_summary' => 'Prepare risk methodology.'])->assertSessionHasNoErrors()->assertRedirect();
        $doc = ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', 'risk_methodology')->firstOrFail();
        foreach (['submit', 'approve'] as $action) {
            $doc->refresh();
            $this->post('/portal/modules/'.$module->id.'/documents/'.$doc->id.'/'.$action, ['version' => $doc->version, 'revision_id' => $doc->latest_revision_id, 'content_hash' => $doc->latestRevision->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'confirm_criteria' => 1])->assertRedirect();
        }
        $this->post('/portal/modules/'.$module->id.'/registers/method', [...$this->base($module), 'document_revision_id' => $doc->fresh()->approved_revision_id, 'document_hash' => $doc->fresh()->approvedRevision->content_hash, 'low_max' => 4, 'medium_max' => 12, 'review_months' => 6, 'acceptance_authority_user_id' => $ownerId, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect();

        return RiskMethod::where('client_module_id', $module->id)->latest('id')->firstOrFail();
    }

    private function create(ClientModule $module, string $kind, array $fields): IsmsRecord
    {
        $this->post('/portal/modules/'.$module->id.'/registers/'.$kind, [...$this->base($module), ...$fields])->assertSessionHasNoErrors()->assertRedirect();

        return IsmsRecord::where('client_module_id', $module->id)->where('kind', $kind)->latest('id')->firstOrFail();
    }

    private function decision(IsmsRecord $record): array
    {
        $record->refresh();

        return ['version' => $record->version, 'revision_id' => $record->latest_revision_id, 'content_hash' => $record->latestRevision->content_hash, 'confirm' => 1];
    }

    private function approve(ClientModule $module, IsmsRecord $record): void
    {
        foreach (['submit', 'approve'] as $action) {
            $this->post('/portal/modules/'.$module->id.'/registers/'.$record->kind.'/'.$record->id.'/'.$action, $this->decision($record))->assertSessionHasNoErrors()->assertRedirect();
        }
    }

    private function asset(ClientModule $module, int $owner): IsmsRecord
    {
        $asset = $this->create($module, 'assets', ['title' => 'Client records', 'owner_user_id' => $owner, 'asset_type' => 'information', 'custodian' => 'Operations', 'location' => 'Managed cloud', 'process' => 'Consulting', 'classification' => 'confidential', 'criticality' => 'high', 'lifecycle' => 'active', 'dependencies' => 'Cloud supplier']);
        $this->approve($module, $asset);

        return $asset;
    }

    private function risk(ClientModule $module, int $owner, IsmsRecord $asset): IsmsRecord
    {
        $risk = $this->create($module, 'risks', ['title' => 'Unauthorised disclosure', 'owner_user_id' => $owner, 'scenario' => 'Client information disclosed through compromised access', 'threat' => 'Credential theft', 'vulnerability' => 'Excessive access', 'existing_controls' => 'Named accounts', 'assessment_basis' => 'Access review sample', 'asset_ids' => [$asset->id], 'inherent_likelihood' => 4, 'inherent_c' => 5, 'inherent_i' => 3, 'inherent_a' => 2, 'current_likelihood' => 3, 'current_c' => 4, 'current_i' => 2, 'current_a' => 2]);
        $this->approve($module, $risk);

        return $risk;
    }

    private function plan(ClientModule $module, int $owner, IsmsRecord $risk): IsmsRecord
    {
        $plan = $this->create($module, 'treatments', ['title' => 'Improve access governance', 'owner_user_id' => $owner, 'parent_id' => $risk->id, 'option' => 'modify', 'actions' => 'Review entitlements and enforce stronger authentication', 'resources' => 'Operations time', 'due_date' => now()->addMonth()->toDateString(), 'target_likelihood' => 1, 'target_c' => 3, 'target_i' => 2, 'target_a' => 2, 'control_keys' => []]);
        $this->approve($module, $plan);

        return $plan;
    }

    public function test_asset_inventory_has_named_review_and_immutable_history(): void
    {
        [, $owner,$module] = $this->workspace();
        $asset = $this->asset($module, $owner->id);
        $first = $asset->latestRevision;
        $this->get('/portal/modules/'.$module->id.'/registers/assets/'.$asset->id)->assertOk()->assertSee('Client records')->assertSee('Version history');
        $this->patch('/portal/modules/'.$module->id.'/registers/assets/'.$asset->id, [...$this->base($module), ...$first->data['fields'], 'version' => $asset->fresh()->version, 'title' => 'Updated client information'])->assertRedirect();
        $this->assertSame($first->id, $asset->fresh()->approved_revision_id);
        $this->assertSame('Client records', $first->fresh()->data['fields']['title']);
        $this->assertDatabaseHas('isms_decisions', ['revision_id' => $first->id, 'approved_by_name' => $owner->name]);
    }

    public function test_risks_require_explicit_approved_operational_method_and_calculate_server_scores(): void
    {
        [, $owner,$module] = $this->workspace();
        $asset = $this->asset($module, $owner->id);
        $this->post('/portal/modules/'.$module->id.'/registers/risks', [...$this->base($module), 'title' => 'Missing method', 'owner_user_id' => $owner->id])->assertSessionHasErrors();
        $this->method($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $this->assertSame(20, $risk->latestRevision->data['scores']['inherent']);
        $this->assertSame(12, $risk->latestRevision->data['scores']['current']);
        $this->assertSame('Medium', $risk->latestRevision->data['scores']['band']);
        $this->assertDatabaseCount('risk_acceptance_decisions', 0);
    }

    public function test_treatment_targets_do_not_lower_observed_risk_or_accept_it(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $risk);
        $this->assertSame(3, $plan->latestRevision->data['scores']['target']);
        $this->get('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id)->assertOk()->assertSee('Treatment execution');
        $this->assertSame(12, $risk->fresh()->approvedRevision->data['scores']['current']);
        $this->assertDatabaseCount('risk_acceptances', 0);
        $this->post('/portal/modules/'.$module->id.'/registers/observations', [...$this->base($module), 'title' => 'Premature observation', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'related_record_id' => $plan->id])->assertSessionHasErrors();
    }

    public function test_evidenced_execution_allows_separate_observed_residual_approval(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $risk);
        $this->post('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id.'/progress', [...$this->decision($plan), 'execution_state' => 'implemented', 'evidence_reference' => 'Access review report TEST-01', 'observed_at' => now()->toDateString(), 'notes' => 'Entitlements checked and changes completed.'])->assertRedirect();
        $observation = $this->create($module, 'observations', ['title' => 'Post-treatment assessment', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'related_record_id' => $plan->id, 'likelihood' => 1, 'c' => 3, 'i' => 2, 'a' => 2, 'evidence_reference' => 'Access review report TEST-01 with implementation verification', 'observed_at' => now()->toDateString(), 'assessment_basis' => 'Checked completed changes and sampled current access']);
        $this->approve($module, $observation);
        $this->assertSame(3, $observation->fresh()->approvedRevision->data['scores']['observed']);
        $this->assertDatabaseCount('risk_acceptances', 0);
    }

    public function test_risk_owner_and_separate_authority_approve_time_limited_acceptance(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $this->post('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id.'/acceptance', [...$this->decision($risk), 'reason' => 'Client accepts the current assessed exposure pending follow-up.', 'expires_at' => now()->addMonths(2)->toDateString()])->assertRedirect();
        $acceptance = DB::table('risk_acceptances')->first();
        $this->assertDatabaseCount('risk_acceptance_decisions', 0);
        $this->post('/portal/modules/'.$module->id.'/registers/acceptances/'.$acceptance->id.'/approve', ['confirm' => 1, 'reason' => 'Authority reviewed the assessment and applicable obligations.'])->assertRedirect();
        $this->assertDatabaseHas('risk_acceptance_decisions', ['acceptance_id' => $acceptance->id, 'decision' => 'approved', 'actor_name' => $owner->name]);
        $this->travel(3)->months();
        $this->get('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id)->assertSee('Expired');
    }

    public function test_foreign_nested_ids_owners_and_assets_cannot_be_linked(): void
    {
        [, $owner,$module] = $this->workspace();
        $asset = $this->asset($module, $owner->id);
        [, $outsider,$other] = $this->workspace('Other Registers');
        $this->get('/portal/modules/'.$other->id.'/registers/assets/'.$asset->id)->assertNotFound();
        $this->get('/portal/modules/'.$module->id.'/registers/assets/'.$asset->id)->assertNotFound();
        $this->post('/portal/modules/'.$other->id.'/registers/assets', [...$this->base($other), 'title' => 'Foreign owner', 'owner_user_id' => $owner->id, 'asset_type' => 'information', 'location' => 'Office', 'process' => 'Delivery', 'classification' => 'internal', 'criticality' => 'low', 'lifecycle' => 'active'])->assertSessionHasErrors('owner_user_id');
    }

    public function test_stale_record_edits_and_revoked_access_are_rejected(): void
    {
        [, $owner,$module] = $this->workspace();
        $asset = $this->asset($module, $owner->id);
        $fields = $asset->latestRevision->data['fields'];
        $version = $asset->fresh()->version;
        $url = '/portal/modules/'.$module->id.'/registers/assets/'.$asset->id;
        $this->patch($url, [...$this->base($module), ...$fields, 'version' => $version, 'title' => 'Newer draft'])->assertRedirect();
        $this->patch($url, [...$this->base($module), ...$fields, 'version' => $version, 'title' => 'Stale draft'])->assertStatus(409);
        $module->update(['access_status' => 'suspended']);
        $this->get($url)->assertOk();
        $this->patch($url, [...$this->base($module), ...$fields, 'version' => $asset->fresh()->version])->assertForbidden();
        $module->update(['access_status' => 'blocked']);
        $this->get($url)->assertNotFound();
    }

    public function test_asset_source_changes_block_risk_approval_until_rebased(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $fields = $risk->latestRevision->data['fields'];
        $this->patch('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id, [...$this->base($module), ...$fields, 'version' => $risk->fresh()->version, 'scenario' => 'Changed scenario to review'])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id.'/submit', $this->decision($risk))->assertRedirect();
        $this->patch('/portal/modules/'.$module->id.'/registers/assets/'.$asset->id, [...$this->base($module), ...$asset->latestRevision->data['fields'], 'version' => $asset->fresh()->version, 'location' => 'New approved site'])->assertRedirect();
        $this->approve($module, $asset);
        $this->post('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id.'/approve', $this->decision($risk))->assertStatus(409);
    }

    public function test_soa_starts_with_93_undecided_references_and_cannot_publish_them(): void
    {
        [, ,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $workspace = SoaWorkspace::where('client_module_id', $module->id)->firstOrFail();
        $this->assertSame(93, $workspace->entries()->count());
        $this->assertSame(93, $workspace->entries()->where('applicability', 'undecided')->count());
        $this->post('/portal/modules/'.$module->id.'/soa/submit', ['version' => $workspace->version, 'confirm' => 1])->assertSessionHasErrors('entries');
        $this->assertDatabaseCount('soa_revisions', 0);
    }

    public function test_soa_exclusion_needs_justification_and_individual_named_confirmation(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $workspace = SoaWorkspace::first();
        $entry = $workspace->entries()->first();
        $url = '/portal/modules/'.$module->id.'/soa/entries/'.$entry->id;
        $data = [...$this->base($module), 'version' => $entry->version, 'applicability' => 'exclude', 'justification' => '', 'basis' => 'Not used within the approved test scope.', 'scope' => 'Consulting', 'implementation_state' => 'not_started', 'risk_ids' => [], 'document_revision_ids' => []];
        $this->patch($url, $data)->assertSessionHasErrors('justification');
        $this->patch($url, [...$data, 'justification' => 'Synthetic exclusion: no relevant activity or obligation identified; practitioner fixture only.'])->assertRedirect();
        $entry->refresh();
        $this->post($url.'/confirm', [...$this->base($module), 'version' => $entry->version, 'content_hash' => $entry->content_hash, 'confirm' => 1])->assertRedirect();
        $this->assertDatabaseHas('soa_entry_reviews', ['entry_id' => $entry->id, 'actor_name' => $owner->name, 'decision' => 'exclude']);
        $this->assertSame('not_started', $entry->implementation_state);
    }

    public function test_soa_full_snapshot_is_immutable_and_later_edits_preserve_it(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $workspace = SoaWorkspace::first();
        foreach ($workspace->entries()->get() as $entry) {
            app(SoaWorkflow::class)->save($workspace, $entry, $owner, [...$this->base($module), 'version' => $entry->version, 'applicability' => 'exclude', 'justification' => 'Synthetic isolated test: activity absent; no applicable dependency or obligation identified.', 'basis' => 'Permissioned synthetic fixture, not a real client applicability decision.', 'scope' => 'Synthetic consulting scope', 'implementation_state' => 'not_started', 'risk_ids' => [], 'document_revision_ids' => []]);
            $entry->refresh();
            app(SoaWorkflow::class)->confirm($workspace, $entry, $owner, $entry->version, $entry->content_hash);
        }
        $workspace->refresh();
        $this->post('/portal/modules/'.$module->id.'/soa/submit', ['version' => $workspace->version, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $workspace->refresh();
        $snapshot = $workspace->latestRevision;
        $this->post('/portal/modules/'.$module->id.'/soa/approve', ['version' => $workspace->version, 'revision_id' => $snapshot->id, 'content_hash' => $snapshot->content_hash, 'confirm' => 1, 'confirm_management_scope' => 1])->assertRedirect();
        $this->assertSame(93, count($snapshot->data['entries']));
        $this->assertDatabaseHas('soa_approvals', ['revision_id' => $snapshot->id, 'approved_by_name' => $owner->name]);
        $entry = $workspace->entries()->first();
        $this->patch('/portal/modules/'.$module->id.'/soa/entries/'.$entry->id, [...$this->base($module), 'version' => $entry->version, 'applicability' => 'include', 'justification' => 'Changed business need.', 'basis' => 'New dependency.', 'scope' => 'Consulting', 'owner_user_id' => $owner->id, 'implementation_state' => 'planned', 'implementation_description' => 'Plan controls', 'evidence_requirements' => 'Future operating records', 'risk_ids' => [], 'document_revision_ids' => []])->assertRedirect();
        $this->assertSame($snapshot->id, $workspace->fresh()->approved_revision_id);
        $this->assertSame('exclude', $snapshot->fresh()->data['entries'][0]['applicability']);
    }

    public function test_soa_control_confirmation_cannot_silently_switch_to_new_scope_sources(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $workspace = SoaWorkspace::first();
        $entry = $workspace->entries()->first();
        $this->patch('/portal/modules/'.$module->id.'/soa/entries/'.$entry->id, [...$this->base($module), 'version' => $entry->version, 'applicability' => 'exclude', 'justification' => 'Synthetic activity absent.', 'basis' => 'No scope dependency identified.', 'scope' => 'Synthetic consulting', 'implementation_state' => 'not_started'])->assertRedirect();
        $entry->refresh();
        $profile = CompanyProfile::where('client_id', $client->id)->first();
        $revision = $profile->revisions()->create(['client_id' => $client->id, 'number' => 2, 'data' => $profile->draft, 'content_hash' => str_repeat('b', 64), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $profile->update(['current_revision_id' => $revision->id]);
        $activation = $module->activations()->create(['client_id' => $client->id, 'number' => 2, 'company_profile_revision_id' => $revision->id, 'context' => $module->currentActivation->context, 'content_hash' => str_repeat('c', 64), 'approved_by_client_user_id' => $owner->id, 'approved_by_name' => $owner->name, 'approved_at' => now()]);
        $module->update(['current_activation_id' => $activation->id]);
        $this->post('/portal/modules/'.$module->id.'/soa/entries/'.$entry->id.'/confirm', [...$this->base($module), 'version' => $entry->version, 'content_hash' => $entry->content_hash, 'confirm' => 1])->assertStatus(409);
    }

    public function test_register_csv_is_private_and_formula_safe(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->create($module, 'assets', ['title' => '=HYPERLINK("https://example.test")', 'owner_user_id' => $owner->id, 'asset_type' => 'information', 'location' => 'Office', 'process' => 'Consulting', 'classification' => 'internal', 'criticality' => 'low', 'lifecycle' => 'active']);
        $response = $this->get('/portal/modules/'.$module->id.'/registers/assets/export');
        $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringContainsString("'=HYPERLINK", $response->streamedContent());
    }

    public function test_risk_owner_and_authority_cannot_impersonate_each_others_decisions(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $riskOwner = $client->clientUsers()->create(['name' => 'Risk Owner', 'email' => 'risk-owner@example.test', 'password' => 'Synthetic!123', 'role' => 'member', 'is_active' => true]);
        $risk = $this->risk($module, $riskOwner->id, $asset);
        $plan = $this->create($module, 'treatments', ['title' => 'Owner reviewed plan', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'option' => 'modify', 'actions' => 'Improve access', 'resources' => 'Operations', 'due_date' => now()->addMonth()->toDateString(), 'target_likelihood' => 1, 'target_c' => 2, 'target_i' => 2, 'target_a' => 2, 'control_keys' => []]);
        $url = '/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id;
        $this->post($url.'/submit', $this->decision($plan))->assertRedirect();
        $this->post($url.'/approve', $this->decision($plan))->assertForbidden();
        $this->actingAs($riskOwner, 'client')->post($url.'/approve', $this->decision($plan))->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id.'/acceptance', [...$this->decision($risk), 'reason' => 'Owner accepts assessed exposure subject to authority.', 'expires_at' => now()->addMonth()->toDateString()])->assertRedirect();
        $request = DB::table('risk_acceptances')->first();
        $this->post('/portal/modules/'.$module->id.'/registers/acceptances/'.$request->id.'/approve', ['confirm' => 1, 'reason' => 'Wrong authority'])->assertForbidden();
        $this->actingAs($owner, 'client')->post('/portal/modules/'.$module->id.'/registers/acceptances/'.$request->id.'/approve', ['confirm' => 1, 'reason' => 'Authority reviewed owner decision.'])->assertRedirect();
        $this->assertDatabaseHas('risk_acceptance_decisions', ['acceptance_id' => $request->id, 'actor_name' => $owner->name]);
    }

    public function test_revocation_and_changed_method_prevent_effective_acceptance(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $this->post('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id.'/acceptance', [...$this->decision($risk), 'reason' => 'Explicit owner request', 'expires_at' => now()->addMonth()->toDateString()])->assertRedirect();
        $request = DB::table('risk_acceptances')->first();
        $base = '/portal/modules/'.$module->id.'/registers/acceptances/'.$request->id;
        $this->post($base.'/revoke', ['confirm' => 1, 'reason' => 'New information requires reassessment'])->assertRedirect();
        $this->post($base.'/approve', ['confirm' => 1, 'reason' => 'Too late'])->assertStatus(409);
        $this->get('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id)->assertSee('Revoked');
        $method = RiskMethod::first();
        $this->post('/portal/modules/'.$module->id.'/registers/method', [...$this->base($module), 'document_revision_id' => $method->document_revision_id, 'document_hash' => $method->document_hash, 'low_max' => 3, 'medium_max' => 10, 'review_months' => 6, 'acceptance_authority_user_id' => $owner->id, 'confirm' => 1])->assertRedirect();
        $this->get('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id)->assertSee('Source or dependency changed');
    }

    public function test_soa_implementation_needs_evidence_and_necessary_treatment_controls_cannot_be_excluded(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $entry = SoaWorkspace::first()->entries()->first();
        $url = '/portal/modules/'.$module->id.'/soa/entries/'.$entry->id;
        $data = [...$this->base($module), 'version' => $entry->version, 'applicability' => 'include', 'justification' => 'Needed for our assessed risk.', 'basis' => 'Client records protection', 'scope' => 'Consulting', 'owner_user_id' => $owner->id, 'implementation_state' => 'implemented', 'implementation_description' => 'Client-declared arrangements', 'evidence_requirements' => 'Operating records'];
        $this->patch($url, $data)->assertSessionHasErrors(['evidence_reference', 'evidence_date', 'evidence_review_due']);
        $plan = $this->create($module, 'treatments', ['title' => 'Necessary control plan', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'option' => 'modify', 'actions' => 'Implement necessary control', 'resources' => 'Operations', 'due_date' => now()->addMonth()->toDateString(), 'target_likelihood' => 1, 'target_c' => 2, 'target_i' => 2, 'target_a' => 2, 'control_keys' => [$entry->control_key]]);
        $this->approve($module, $plan);
        $this->patch($url, [...$data, 'applicability' => 'exclude', 'implementation_state' => 'not_started', 'justification' => 'Contradicts approved plan'])->assertSessionHasErrors('justification');
    }

    public function test_custom_controls_and_individual_client_confirmations_are_required(): void
    {
        [$client,$owner,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $workspace = SoaWorkspace::first();
        $this->post('/portal/modules/'.$module->id.'/soa/custom', ['version' => $workspace->version, 'description' => 'Client-specific segregation verification', 'change_reason' => 'Additional necessary control'])->assertRedirect();
        $this->assertSame(94, $workspace->entries()->count());
        $entry = $workspace->entries()->where('is_custom', true)->first();
        $url = '/portal/modules/'.$module->id.'/soa/entries/'.$entry->id;
        $this->patch($url, [...$this->base($module), 'version' => 0, 'applicability' => 'include', 'justification' => 'Specific customer contract need', 'basis' => 'Contract review', 'scope' => 'Consulting', 'owner_user_id' => $owner->id, 'implementation_state' => 'planned', 'implementation_description' => 'Prepare verification', 'evidence_requirements' => 'Verification records'])->assertRedirect();
        $entry->refresh();
        $manager = $client->clientUsers()->create(['name' => 'Manager', 'email' => 'manager-register@example.test', 'password' => 'Synthetic!123', 'role' => 'member', 'is_active' => true]);
        $module->members()->create(['client_user_id' => $manager->id, 'role' => 'manager']);
        $this->actingAs($manager, 'client')->post($url.'/confirm', ['version' => $entry->version, 'content_hash' => $entry->content_hash, 'confirm' => 1])->assertForbidden();
        $this->actingAs($owner, 'client')->post($url.'/confirm', ['version' => $entry->version, 'content_hash' => $entry->content_hash, 'confirm' => 1])->assertRedirect();
    }

    public function test_foreign_assets_ratings_and_cached_inactive_actors_cannot_bypass_guards(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        [, $foreign,$other] = $this->workspace('Foreign asset client');
        $otherAsset = $this->asset($other, $foreign->id);
        $this->actingAs($owner, 'client');
        $data = [...$this->base($module), 'title' => 'Bad asset link', 'owner_user_id' => $owner->id, 'scenario' => 'Loss', 'threat' => 'Loss', 'vulnerability' => 'Exposure', 'existing_controls' => 'Basic', 'assessment_basis' => 'Sample', 'asset_ids' => [$otherAsset->id], 'inherent_likelihood' => 3, 'inherent_c' => 4, 'inherent_i' => 2, 'inherent_a' => 2, 'current_likelihood' => 2, 'current_c' => 3, 'current_i' => 2, 'current_a' => 2];
        $this->post('/portal/modules/'.$module->id.'/registers/risks', $data)->assertSessionHasErrors('references');
        $this->post('/portal/modules/'.$module->id.'/registers/risks', [...$data, 'asset_ids' => [$asset->id], 'current_likelihood' => 0])->assertSessionHasErrors('current_likelihood');
        DB::table('client_users')->where('id', $owner->id)->update(['is_active' => false]);
        try {
            app(RecordWorkflow::class)->save($module, $owner, 'risks', [...$data, 'asset_ids' => [$asset->id]]);
        } catch (HttpException $e) {
            $this->assertContains($e->getStatusCode(), [403, 404]);
        }
        $this->assertSame(0, IsmsRecord::where('client_module_id', $module->id)->where('kind', 'risks')->count());
    }

    public function test_stale_criteria_forms_cannot_rollback_new_authority_or_bands(): void
    {
        [, $owner,$module] = $this->workspace();
        $method = $this->method($module, $owner->id);
        $old = [...$this->base($module), 'document_revision_id' => $method->document_revision_id, 'document_hash' => $method->document_hash, 'low_max' => 4, 'medium_max' => 12, 'review_months' => 6, 'acceptance_authority_user_id' => $owner->id, 'confirm' => 1];
        $this->post('/portal/modules/'.$module->id.'/registers/method', [...$old, 'low_max' => 3, 'medium_max' => 10])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/method', $old)->assertStatus(409);
        $this->assertSame(2, RiskMethod::where('client_module_id', $module->id)->count());
    }

    public function test_stale_treatment_can_be_returned_without_current_parent_assessment(): void
    {
        [, $owner,$module] = $this->workspace();
        $method = $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $risk);
        $url = '/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id;
        $this->patch($url, [...$this->base($module), ...$plan->latestRevision->data['fields'], 'version' => $plan->fresh()->version, 'actions' => 'New proposed work'])->assertRedirect();
        $this->post($url.'/submit', $this->decision($plan))->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/method', [...$this->base($module), 'document_revision_id' => $method->document_revision_id, 'document_hash' => $method->document_hash, 'low_max' => 3, 'medium_max' => 10, 'review_months' => 6, 'acceptance_authority_user_id' => $owner->id, 'confirm' => 1])->assertRedirect();
        $this->post($url.'/return', [...$this->decision($plan), 'reason' => 'Reassess under changed criteria.'])->assertRedirect();
        $this->assertSame('draft', $plan->fresh()->status);
    }

    public function test_approved_evidence_cannot_be_reparented_through_a_draft(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $a = $this->risk($module, $owner->id, $asset);
        $b = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $a);
        $this->post('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id.'/progress', [...$this->decision($plan), 'execution_state' => 'implemented', 'evidence_reference' => 'Plan A evidence', 'observed_at' => now()->toDateString(), 'notes' => 'Verified risk A treatment.'])->assertRedirect();
        $this->patch('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id, [...$this->base($module), ...$plan->latestRevision->data['fields'], 'version' => $plan->fresh()->version, 'parent_id' => $b->id])->assertSessionHasErrors('parent_id');
        $this->post('/portal/modules/'.$module->id.'/registers/observations', [...$this->base($module), 'title' => 'Wrong risk observation', 'owner_user_id' => $owner->id, 'parent_id' => $b->id, 'related_record_id' => $plan->id, 'likelihood' => 1, 'c' => 2, 'i' => 2, 'a' => 2, 'evidence_reference' => 'Risk A evidence cannot support B', 'observed_at' => now()->toDateString(), 'assessment_basis' => 'Wrong risk evidence'])->assertStatus(422);
    }

    public function test_observation_dates_cannot_bypass_post_implementation_check_with_human_strings(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $plan = $this->plan($module, $owner->id, $risk);
        $this->post('/portal/modules/'.$module->id.'/registers/treatments/'.$plan->id.'/progress', [...$this->decision($plan), 'execution_state' => 'implemented', 'evidence_reference' => 'Current dated evidence', 'observed_at' => now()->toDateString(), 'notes' => 'Implementation completed.'])->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/observations', [...$this->base($module), 'title' => 'Old observation', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'related_record_id' => $plan->id, 'likelihood' => 1, 'c' => 2, 'i' => 2, 'a' => 2, 'evidence_reference' => 'Old unrelated evidence', 'observed_at' => 'January 1 2020', 'assessment_basis' => 'Predates implementation'])->assertSessionHasErrors('observed_at');
    }

    public function test_soa_accepts_reviewed_risk_links_and_rejects_changed_releases(): void
    {
        [, $owner, $module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $entry = SoaEntry::first();
        $url = '/portal/modules/'.$module->id.'/soa/entries/'.$entry->id;
        $data = [...$this->base($module), 'version' => 0, 'applicability' => 'include', 'justification' => 'Needed for the reviewed disclosure risk.', 'basis' => 'Approved risk assessment.', 'scope' => 'Consulting', 'owner_user_id' => $owner->id, 'implementation_state' => 'planned', 'implementation_description' => 'Planned security direction.', 'evidence_requirements' => 'Approved policy and review records.', 'risk_ids' => [$risk->id]];
        $this->get($url)->assertOk()->assertSee('dependency_revisions['.$risk->id.']', false);
        $this->patch($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($risk->fresh()->approved_revision_id, $entry->fresh()->links['risks'][0]['revision_id']);
        $this->patch('/portal/modules/'.$module->id.'/registers/risks/'.$risk->id, [...$this->base($module), ...$risk->latestRevision->data['fields'], 'version' => $risk->fresh()->version, 'title' => 'Reassessed disclosure risk'])->assertRedirect();
        $this->approve($module, $risk);
        $this->patch($url, [...$data, 'version' => $entry->fresh()->version])->assertStatus(409);
    }

    public function test_saved_forms_cannot_bind_an_unseen_new_asset_revision(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $old = [...$this->base($module), ...$risk->latestRevision->data['fields'], 'title' => 'Old open form'];
        $this->patch('/portal/modules/'.$module->id.'/registers/assets/'.$asset->id, [...$this->base($module), ...$asset->latestRevision->data['fields'], 'version' => $asset->fresh()->version, 'location' => 'New approved asset location'])->assertRedirect();
        $this->approve($module, $asset);
        $this->post('/portal/modules/'.$module->id.'/registers/risks', $old)->assertStatus(409);
    }

    public function test_control_reference_keys_are_exact_even_with_case_insensitive_database_collation(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->method($module, $owner->id);
        $asset = $this->asset($module, $owner->id);
        $risk = $this->risk($module, $owner->id, $asset);
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $this->post('/portal/modules/'.$module->id.'/registers/treatments', [...$this->base($module), 'title' => 'Noncanonical control', 'owner_user_id' => $owner->id, 'parent_id' => $risk->id, 'option' => 'modify', 'actions' => 'Proposed control work', 'resources' => 'Operations', 'due_date' => now()->addMonth()->toDateString(), 'target_likelihood' => 1, 'target_c' => 2, 'target_i' => 2, 'target_a' => 2, 'control_keys' => ['a.5.1']])->assertSessionHasErrors('control_keys');
    }

    public function test_frozen_soa_exports_expose_decision_dates_and_expired_evidence_reassessment(): void
    {
        [, $owner,$module] = $this->workspace();
        $this->post('/portal/modules/'.$module->id.'/soa/initialize')->assertRedirect();
        $workspace = SoaWorkspace::first();
        foreach ($workspace->entries()->get() as $i => $entry) {
            $fields = ['applicability' => 'exclude', 'justification' => 'Synthetic no activity or obligation requiring this control.', 'basis' => 'Synthetic testing only.', 'scope' => 'Consulting', 'implementation_state' => 'not_started'];
            if ($i === 0) {
                $fields = [...$fields, 'applicability' => 'include', 'owner_user_id' => $owner->id, 'implementation_state' => 'implemented', 'implementation_description' => 'Synthetic implemented arrangement', 'evidence_requirements' => 'Dated operating record', 'evidence_reference' => 'TEST-EVIDENCE', 'evidence_date' => now()->toDateString(), 'evidence_review_due' => now()->addDay()->toDateString()];
            }
            app(SoaWorkflow::class)->save($workspace, $entry, $owner, [...$this->base($module), 'version' => $entry->version, ...$fields]);
            $entry->refresh();
            app(SoaWorkflow::class)->confirm($workspace, $entry, $owner, $entry->version, $entry->content_hash);
        }
        $this->post('/portal/modules/'.$module->id.'/soa/submit', ['version' => $workspace->fresh()->version, 'confirm' => 1])->assertRedirect();
        $workspace->refresh();
        $revision = $workspace->latestRevision;
        $this->post('/portal/modules/'.$module->id.'/soa/approve', ['version' => $workspace->version, 'revision_id' => $revision->id, 'content_hash' => $revision->content_hash, 'confirm' => 1, 'confirm_management_scope' => 1])->assertRedirect();
        $this->travel(2)->days();
        $response = $this->get('/portal/modules/'.$module->id.'/soa/revisions/'.$revision->id.'/export');
        $response->assertOk();
        $this->assertStringContainsString('reassessment required', $response->streamedContent());
        $this->assertStringContainsString('Evidence review due', $response->streamedContent());
        $this->assertStringContainsString('Decision reviewed at', $response->streamedContent());
        $this->get('/portal/modules/'.$module->id.'/soa')->assertSee('Reassessment required');
    }
}
