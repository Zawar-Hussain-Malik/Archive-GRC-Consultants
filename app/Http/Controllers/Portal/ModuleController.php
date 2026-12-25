<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveModuleActivationRequest;
use App\Models\Client;
use App\Models\ClientModule;
use App\Models\ClientModuleMember;
use App\Models\CompanyProfile;
use App\Models\ComplianceModule;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\ComplianceAudit;
use App\Services\Compliance\ModuleActivationService;
use App\Services\Compliance\ModuleMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __construct(private readonly ComplianceAccess $access) {}

    public function index(Request $request): View
    {
        $client = Client::findOrFail($request->user('client')->client_id);

        return view('portal.modules.index', ['modules' => ClientModule::with('module')->where('client_id', $client->id)->where('access_status', '!=', 'blocked')->get(), 'available' => ComplianceModule::where('is_available', true)->get(), 'client' => $client]);
    }

    public function requestAccess(Request $request, ComplianceAudit $audit): RedirectResponse
    {
        $actor = $request->user('client');
        $client = Client::findOrFail($actor->client_id);
        abort_unless($actor->role === 'account_owner' && $client->status !== 'archived', 403);
        $data = $request->validate(['module_code' => ['required', Rule::exists('compliance_modules', 'code')->where('is_available', true)]]);
        $definition = ComplianceModule::where('code', $data['module_code'])->firstOrFail();
        DB::transaction(function () use ($client, $definition, $actor, $audit): void {
            $module = ClientModule::firstOrCreate(['client_id' => $client->id, 'compliance_module_id' => $definition->id], ['module_release' => $definition->release, 'access_status' => 'requested', 'onboarding_status' => 'not_started']);
            if ($module->wasRecentlyCreated) {
                $audit->record($client->id, $module->id, $actor, 'module_requested');
            }
        });

        return redirect()->route('portal.modules.index')->with('success', 'Your module request is recorded. Achieve will authorise access separately.');
    }

    public function show(Request $request, ClientModule $clientModule): View
    {
        $actor = $request->user('client');
        abort_unless($this->access->canRead($clientModule, $actor), 404);
        $clientModule->load('module', 'members.user', 'currentActivation.profileRevision', 'activations.profileRevision', 'submittedProfile');

        return view('portal.modules.show', ['programme' => $clientModule, 'profile' => CompanyProfile::with('currentRevision')->where('client_id', $clientModule->client_id)->first(), 'canEdit' => $this->access->canEdit($clientModule, $actor), 'canApprove' => $this->access->canApprove($clientModule, $actor), 'canManage' => $this->access->canManageMembers($clientModule, $actor), 'users' => $clientModule->client->clientUsers()->where('is_active', true)->where('role', '!=', 'auditor')->get(), 'fields' => SaveModuleActivationRequest::FIELDS, 'events' => DB::table('compliance_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->latest('id')->limit(30)->get()]);
    }

    public function save(SaveModuleActivationRequest $request, ClientModule $clientModule, ModuleActivationService $activation): RedirectResponse
    {
        $activation->save($clientModule, $request->validated(), $request->integer('version'), $request->user('client'));

        return $this->back($clientModule, 'Activation draft saved.');
    }

    public function submit(Request $request, ClientModule $clientModule, ModuleActivationService $activation): RedirectResponse
    {
        $this->decisionInput($request);
        $request->validate(['company_profile_revision_id' => ['required', 'integer', 'min:1']]);
        $activation->submit($clientModule, $request->integer('version'), $request->integer('company_profile_revision_id'), $request->user('client'));

        return $this->back($clientModule, 'Setup submitted for approval.');
    }

    public function approve(Request $request, ClientModule $clientModule, ModuleActivationService $activation): RedirectResponse
    {
        $this->decisionInput($request);
        $activation->approve($clientModule, $request->integer('version'), $request->user('client'));

        return $this->back($clientModule, 'ISO 27001 setup activated with an approved declared baseline.');
    }

    public function returnForChanges(Request $request, ClientModule $clientModule, ModuleActivationService $activation): RedirectResponse
    {
        $request->validate(['version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000']]);
        $activation->returnForChanges($clientModule, $request->integer('version'), $request->string('reason')->toString(), $request->user('client'));

        return $this->back($clientModule, 'Setup returned for changes.');
    }

    public function member(Request $request, ClientModule $clientModule, ModuleMembershipService $members): RedirectResponse
    {
        abort_unless($this->access->canRead($clientModule, $request->user('client')), 404);
        abort_unless($this->access->canManageMembers($clientModule, $request->user('client')), 403);
        $request->validate(['client_user_id' => ['required', 'integer'], 'role' => ['required', Rule::in(array_keys(ClientModuleMember::ROLES))]]);
        $members->assign($clientModule, $request->integer('client_user_id'), $request->string('role')->toString(), $request->user('client'));

        return $this->back($clientModule, 'Programme role updated.');
    }

    public function removeMember(Request $request, ClientModule $clientModule, int $clientUser, ModuleMembershipService $members): RedirectResponse
    {
        $members->remove($clientModule, $clientUser, $request->user('client'));

        return $this->back($clientModule, 'Programme role removed.');
    }

    private function decisionInput(Request $request): void
    {
        $request->validate(['version' => ['required', 'integer', 'min:0'], 'confirm' => ['accepted']]);
    }

    private function back(ClientModule $module, string $message): RedirectResponse
    {
        return redirect()->route('portal.modules.show', $module)->with('success', $message);
    }
}
