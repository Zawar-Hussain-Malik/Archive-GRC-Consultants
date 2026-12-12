<?php

namespace App\Services\Compliance;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\CompanyProfile;
use App\Models\CompanyProfileRevision;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CompanyProfileService
{
    public function __construct(private readonly ComplianceAudit $audit) {}

    public function defaults(Client $client): array
    {
        $website = $client->website;

        return ['legal_name' => $client->legal_name ?: $client->company, 'trading_name' => $client->company, 'industry' => $client->industry, 'website' => $website && ! str_starts_with($website, 'http') ? 'https://'.$website : $website, 'country' => $client->country, 'company_size' => $client->company_size, 'people' => []];
    }

    public function save(Client $client, array $input, int $version, ClientUser|User $actor): CompanyProfile
    {
        return DB::transaction(function () use ($client, $input, $version, $actor): CompanyProfile {
            $this->assertWriter($client, $actor);
            $profile = CompanyProfile::firstOrCreate(['client_id' => $client->id], ['draft' => $this->defaults($client), 'version' => 0]);
            $profile = CompanyProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            abort_if($profile->version !== $version, 409, 'The company profile changed. Reload it before saving.');
            $data = Arr::only($input, ['legal_name', 'trading_name', 'industry', 'registration_number', 'country', 'company_size', 'website', 'business_objectives']);
            foreach (['services', 'sites', 'departments', 'processes', 'systems', 'suppliers'] as $key) {
                $data[$key] = collect(preg_split('/\r\n|\r|\n/', $input[$key] ?? ''))->map(fn ($item) => trim($item))->filter(fn ($item) => $item !== '')->values()->all();
            }
            $data['people'] = collect($input['people'] ?? [])->map(fn (array $person) => array_map(fn ($value) => is_string($value) ? trim($value) : $value, Arr::only($person, ['name', 'title', 'department', 'reports_to'])))->filter(fn (array $person) => filled($person['name'] ?? null) || filled($person['title'] ?? null))->values()->all();
            $profile->update(['draft' => $data, 'version' => $profile->version + 1]);
            $this->audit->record($client->id, null, $actor, 'company_draft_saved', ['version' => $profile->version]);

            return $profile;
        }, 3);
    }

    public function approve(Client $client, int $version, ClientUser $actor): CompanyProfileRevision
    {
        return DB::transaction(function () use ($client, $version, $actor): CompanyProfileRevision {
            $this->assertWriter($client, $actor);
            abort_unless($actor->role === 'account_owner', 403);
            $profile = CompanyProfile::where('client_id', $client->id)->lockForUpdate()->firstOrFail();
            abort_if($profile->version !== $version, 409, 'The company profile changed. Review the current draft before approving.');
            Validator::make($profile->draft, ['legal_name' => ['required', 'string', 'max:255'], 'services' => ['required', 'array', 'min:1'], 'sites' => ['required', 'array', 'min:1'], 'people' => ['required', 'array', 'min:1'], 'people.*.name' => ['required', 'string'], 'people.*.title' => ['required', 'string']])->validate();
            $revision = $profile->revisions()->create(['client_id' => $client->id, 'number' => ((int) $profile->revisions()->max('number')) + 1, 'data' => $profile->draft, 'content_hash' => hash('sha256', json_encode($profile->draft, JSON_THROW_ON_ERROR)), 'approved_by_client_user_id' => $actor->id, 'approved_by_name' => $actor->name, 'approved_at' => now()]);
            $profile->update(['current_revision_id' => $revision->id, 'version' => $profile->version + 1]);
            $identity = Arr::only($profile->draft, ['legal_name', 'industry', 'country', 'company_size', 'website']);
            $client->update([...$identity, 'company' => data_get($profile->draft, 'trading_name') ?: $profile->draft['legal_name']]);
            $this->audit->record($client->id, null, $actor, 'company_profile_approved', ['revision_id' => $revision->id, 'number' => $revision->number]);

            return $revision;
        }, 3);
    }

    private function assertWriter(Client $client, ClientUser|User $actor): void
    {
        abort_if($client->trashed() || ! ($actor->is_active ?? true), 403);
        abort_if($client->status === 'archived', 403, 'Archived organisations are read-only.');
        if ($actor instanceof ClientUser) {
            abort_unless($actor->client_id === $client->id && in_array($actor->role, ['account_owner', 'member'], true), 403);
        } else {
            abort_unless($actor->isAdmin() || ($actor->isConsultant() && DB::table('client_staff_assignments')->where('client_id', $client->id)->where('user_id', $actor->id)->exists()), 403);
        }
    }
}
