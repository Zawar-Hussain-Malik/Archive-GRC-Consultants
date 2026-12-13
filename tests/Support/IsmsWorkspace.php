<?php

namespace Tests\Support;

use App\Http\Requests\SaveModuleActivationRequest;
use App\Models\Client;
use App\Models\ClientModule;
use App\Models\CompanyProfile;
use App\Models\ComplianceModule;
use App\Models\IsmsRecord;
use App\Models\ProgrammeDocument;
use App\Models\RiskMethod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

trait IsmsWorkspace
{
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
}
