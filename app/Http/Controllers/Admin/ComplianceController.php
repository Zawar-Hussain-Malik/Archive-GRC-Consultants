<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCompanyProfileRequest;
use App\Models\Client;
use App\Models\ClientModule;
use App\Models\ClientModuleMember;
use App\Models\CompanyProfile;
use App\Models\ComplianceModule;
use App\Models\User;
use App\Services\Compliance\CompanyProfileService;
use App\Services\Compliance\ComplianceAudit;
use App\Services\Compliance\ModuleMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplianceController extends Controller
{
    public function index(): View
    {
        return view('admin.compliance.index', ['programmes' => ClientModule::with('client', 'module')->whereHas('client')->latest()->paginate(20), 'clients' => Client::orderBy('company')->get()]);
    }

    public function show(Client $client): View
    {
        return view('admin.compliance.client', ['client' => $client, 'programmes' => $client->complianceModules()->with('module', 'members.user', 'currentActivation.profileRevision')->get(), 'modules' => ComplianceModule::where('is_available', true)->get(), 'staff' => User::where('role', 'editor')->where('is_active', true)->orderBy('name')->get(), 'assignedStaff' => $client->assignedStaff, 'users' => $client->clientUsers()->where('is_active', true)->get(), 'profile' => $client->companyProfile?->load('currentRevision'), 'events' => DB::table('compliance_events')->where('client_id', $client->id)->latest('id')->limit(30)->get()]);
    }

    public function grant(Request $request, Client $client, ComplianceAudit $audit): RedirectResponse
    {
        $request->validate(['module_code' => ['required', Rule::exists('compliance_modules', 'code')->where('is_available', true)]]);
        $definition = ComplianceModule::where('code', $request->module_code)->firstOrFail();
        DB::transaction(function () use ($request, $client, $definition, $audit): void {
            Client::whereKey($client->id)->lockForUpdate()->firstOrFail();
            $module = ClientModule::firstOrCreate(['client_id' => $client->id, 'compliance_module_id' => $definition->id], ['module_release' => $definition->release, 'access_status' => 'granted', 'onboarding_status' => 'not_started', 'granted_by' => $request->user('web')->id, 'granted_at' => now()]);
            if ($module->wasRecentlyCreated || $module->access_status === 'requested') {
                if (! $module->wasRecentlyCreated) {
                    $module->update(['access_status' => 'granted', 'granted_by' => $request->user('web')->id, 'granted_at' => now(), 'version' => $module->version + 1]);
                }
                $audit->record($client->id, $module->id, $request->user('web'), 'module_granted', ['edition' => $definition->edition, 'module_release' => $module->module_release]);
            }
        }, 3);

        return $this->back($client, 'Module access recorded. Existing suspended or archived grants require an explicit access-state change.');
    }

    public function update(Request $request, Client $client, ClientModule $clientModule, ComplianceAudit $audit): RedirectResponse
    {
        $this->related($client, $clientModule);
        $request->validate(['version' => ['required', 'integer', 'min:0'], 'access_status' => ['required', Rule::in(['granted', 'suspended', 'blocked', 'archived'])], 'reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $clientModule, $audit): void {
            $record = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            abort_if($record->version !== $request->integer('version'), 409, 'Module access changed. Reload before applying another access decision.');
            $previous = $record->access_status;
            $record->update(['access_status' => $request->access_status, 'version' => $record->version + 1, 'granted_by' => $record->granted_by ?? ($request->access_status === 'granted' ? $request->user('web')->id : null), 'granted_at' => $record->granted_at ?? ($request->access_status === 'granted' ? now() : null)]);
            $audit->record($record->client_id, $record->id, $request->user('web'), 'module_access_changed', ['from' => $previous, 'to' => $record->access_status, 'reason' => $request->reason]);
        }, 3);

        return $this->back($client, 'Module access state changed. Approved baselines were preserved.');
    }

    public function staff(Request $request, Client $client, ComplianceAudit $audit): RedirectResponse
    {
        $request->validate(['user_id' => ['required', Rule::exists('users', 'id')->where('role', 'editor')->where('is_active', true)]]);
        DB::transaction(function () use ($request, $client, $audit): void {
            DB::table('client_staff_assignments')->updateOrInsert(['client_id' => $client->id, 'user_id' => $request->integer('user_id')], ['assigned_by' => $request->user('web')->id, 'created_at' => now(), 'updated_at' => now()]);
            $audit->record($client->id, null, $request->user('web'), 'staff_assigned', ['user_id' => $request->integer('user_id')]);
        });

        return $this->back($client, 'Consultant assigned to this organisation.');
    }

    public function removeStaff(Request $request, Client $client, User $user, ComplianceAudit $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $client, $user, $audit): void {
            $assignment = DB::table('client_staff_assignments')->where('client_id', $client->id)->where('user_id', $user->id)->lockForUpdate()->first();
            abort_unless($assignment, 404);
            DB::table('client_staff_assignments')->where('id', $assignment->id)->delete();
            $audit->record($client->id, null, $request->user('web'), 'staff_unassigned', ['user_id' => $user->id]);
        });

        return $this->back($client, 'Consultant assignment removed.');
    }

    public function member(Request $request, Client $client, ClientModule $clientModule, ModuleMembershipService $members): RedirectResponse
    {
        $this->related($client, $clientModule);
        $request->validate(['client_user_id' => ['required', 'integer'], 'role' => ['required', Rule::in(array_keys(ClientModuleMember::ROLES))]]);
        $members->assign($clientModule, $request->integer('client_user_id'), $request->string('role')->toString(), $request->user('web'));

        return $this->back($client, 'Programme role assigned.');
    }

    public function removeMember(Request $request, Client $client, ClientModule $clientModule, int $clientUser, ModuleMembershipService $members): RedirectResponse
    {
        $this->related($client, $clientModule);
        $members->remove($clientModule, $clientUser, $request->user('web'));

        return $this->back($client, 'Programme role removed.');
    }

    public function company(Client $client, CompanyProfileService $profiles): View
    {
        $profile = CompanyProfile::with('currentRevision', 'revisions')->where('client_id', $client->id)->first();

        return view('admin.compliance.company', ['client' => $client, 'profile' => $profile, 'data' => $profile?->draft ?? $profiles->defaults($client), 'canWrite' => $client->status !== 'archived']);
    }

    public function saveCompany(SaveCompanyProfileRequest $request, Client $client, CompanyProfileService $profiles): RedirectResponse
    {
        $profiles->save($client, $request->validated(), $request->integer('version'), $request->user('web'));

        return redirect()->route('admin.compliance.company', $client)->with('success', 'Company draft saved for client review. An account owner must approve it in the client portal.');
    }

    private function related(Client $client, ClientModule $module): void
    {
        abort_unless($module->client_id === $client->id, 404);
    }

    private function back(Client $client, string $message): RedirectResponse
    {
        return redirect()->route('admin.compliance.client', $client)->with('success', $message);
    }
}
