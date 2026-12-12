<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCompanyProfileRequest;
use App\Models\Client;
use App\Models\CompanyProfile;
use App\Services\Compliance\CompanyProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function edit(Request $request, CompanyProfileService $profiles): View
    {
        $actor = $request->user('client');
        $client = Client::findOrFail($actor->client_id);
        $profile = CompanyProfile::with('currentRevision', 'revisions')->where('client_id', $client->id)->first();

        return view('portal.company', ['client' => $client, 'profile' => $profile, 'data' => $profile?->draft ?? $profiles->defaults($client), 'canWrite' => $actor->role !== 'viewer' && $client->status !== 'archived', 'canApprove' => $actor->role === 'account_owner' && $client->status !== 'archived']);
    }

    public function update(SaveCompanyProfileRequest $request, CompanyProfileService $profiles): RedirectResponse
    {
        $actor = $request->user('client');
        $profiles->save(Client::findOrFail($actor->client_id), $request->validated(), $request->integer('version'), $actor);

        return redirect()->route('portal.company.edit')->with('success', 'Company draft saved. Existing approved baselines remain unchanged.');
    }

    public function approve(Request $request, CompanyProfileService $profiles): RedirectResponse
    {
        $request->validate(['version' => ['required', 'integer', 'min:0'], 'confirm' => ['accepted']]);
        $actor = $request->user('client');
        $profiles->approve(Client::findOrFail($actor->client_id), $request->integer('version'), $actor);

        return redirect()->route('portal.company.edit')->with('success', 'Company baseline approved. It is now available for module activation.');
    }
}
