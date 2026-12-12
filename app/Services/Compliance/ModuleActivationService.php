<?php

namespace App\Services\Compliance;

use App\Http\Requests\SaveModuleActivationRequest;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\CompanyProfile;
use App\Models\ModuleActivation;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ModuleActivationService
{
    public function __construct(private readonly ComplianceAccess $access, private readonly ComplianceAudit $audit) {}

    public function save(ClientModule $module, array $data, int $version, ClientUser $actor): void
    {
        DB::transaction(function () use ($module, $data, $version, $actor): void {
            $record = $this->locked($module, $version, $actor);
            abort_if($record->onboarding_status === 'in_review', 409, 'Return this submission for changes before editing it.');
            $record->update(['draft' => Arr::only($data, [...array_keys(SaveModuleActivationRequest::FIELDS), 'climate_relevance']), 'onboarding_status' => 'draft', 'version' => $record->version + 1, 'submitted_profile_revision_id' => null, 'submitted_hash' => null]);
            $this->audit->record($record->client_id, $record->id, $actor, 'activation_draft_saved', ['version' => $record->version]);
        }, 3);
    }

    public function submit(ClientModule $module, int $version, int $reviewedProfileId, ClientUser $actor): void
    {
        DB::transaction(function () use ($module, $version, $reviewedProfileId, $actor): void {
            $record = $this->locked($module, $version, $actor);
            abort_unless($record->onboarding_status === 'draft', 409, 'Save a setup draft before submitting.');
            Validator::make($record->draft ?? [], SaveModuleActivationRequest::completionRules())->validate();
            $profile = CompanyProfile::where('client_id', $record->client_id)->lockForUpdate()->first();
            if (! $profile?->current_revision_id) {
                throw ValidationException::withMessages(['company_profile' => 'An account owner must approve the company profile before submission.']);
            }
            abort_unless($profile->current_revision_id === $reviewedProfileId, 409, 'The company baseline changed after this form was opened. Reload and review the current company revision before submitting.');
            $hash = $this->hash($record->draft, $profile->current_revision_id);
            $record->update(['submitted_profile_revision_id' => $profile->current_revision_id, 'submitted_hash' => $hash, 'onboarding_status' => 'in_review', 'version' => $record->version + 1]);
            $this->audit->record($record->client_id, $record->id, $actor, 'activation_submitted', ['profile_revision_id' => $profile->current_revision_id, 'version' => $record->version]);
        }, 3);
    }

    public function approve(ClientModule $module, int $version, ClientUser $actor): ModuleActivation
    {
        return DB::transaction(function () use ($module, $version, $actor): ModuleActivation {
            $record = $this->locked($module, $version, $actor, true);
            abort_unless($record->onboarding_status === 'in_review', 409, 'Only a submitted baseline can be approved.');
            $profile = CompanyProfile::where('client_id', $record->client_id)->lockForUpdate()->firstOrFail();
            abort_unless($profile->current_revision_id === $record->submitted_profile_revision_id, 409, 'The approved company profile changed. Return the setup for changes and submit it again.');
            abort_unless(hash_equals($record->submitted_hash ?? '', $this->hash($record->draft, $profile->current_revision_id)), 409, 'The submission changed. Submit the current setup again.');
            $activation = $record->activations()->create(['client_id' => $record->client_id, 'number' => ((int) $record->activations()->max('number')) + 1, 'company_profile_revision_id' => $profile->current_revision_id, 'context' => $record->draft, 'content_hash' => $record->submitted_hash, 'approved_by_client_user_id' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()]);
            $record->update(['onboarding_status' => 'active', 'current_activation_id' => $activation->id, 'version' => $record->version + 1]);
            $this->audit->record($record->client_id, $record->id, $actor, 'activation_approved', ['activation_id' => $activation->id, 'profile_revision_id' => $profile->current_revision_id]);

            return $activation;
        }, 3);
    }

    public function returnForChanges(ClientModule $module, int $version, string $reason, ClientUser $actor): void
    {
        DB::transaction(function () use ($module, $version, $reason, $actor): void {
            $record = $this->locked($module, $version, $actor, true);
            abort_unless($record->onboarding_status === 'in_review', 409);
            $record->update(['onboarding_status' => 'draft', 'submitted_profile_revision_id' => null, 'submitted_hash' => null, 'version' => $record->version + 1]);
            $this->audit->record($record->client_id, $record->id, $actor, 'activation_returned', ['reason' => $reason, 'version' => $record->version]);
        }, 3);
    }

    private function locked(ClientModule $module, int $version, ClientUser $actor, bool $approval = false): ClientModule
    {
        $record = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
        abort_unless($this->access->canRead($record, $actor), 404);
        abort_unless($approval ? $this->access->canApprove($record, $actor) : $this->access->canEdit($record, $actor), 403, 'You do not have permission to change this module.');
        abort_if($record->version !== $version, 409, 'The module changed. Reload its current setup before continuing.');

        return $record;
    }

    private function hash(array $context, int $profileId): string
    {
        return hash('sha256', json_encode(['context' => $context, 'company_profile_revision_id' => $profileId], JSON_THROW_ON_ERROR));
    }
}
