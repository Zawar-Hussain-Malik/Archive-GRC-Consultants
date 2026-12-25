<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ComplianceAuditRun;
use App\Models\ComplianceFinding;
use App\Services\Compliance\Audits\AuditWorkflow;
use App\Services\Compliance\Audits\FindingWorkflow;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplianceAuditController extends Controller
{
    public function __construct(private RegisterGuard $guard, private AuditWorkflow $audits, private FindingWorkflow $findings, private ComplianceAccess $access) {}

    private function read(Request $request, ClientModule $module, $record = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($record) {
            abort_unless($record->client_id === $module->client_id && $record->client_module_id === $module->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, array $selected = []): array
    {
        $term = $request->query('owner_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $query = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
        $users = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get();
        $users = $users->merge((clone $query)->whereKey($selected)->get())->unique('id');
        $people = [];
        foreach (['auditor', 'auditee'] as $role) {
            $search = $request->query($role.'_search', '');
            abort_unless(is_string($search) && mb_strlen($search) <= 200, 422);
            $id = preg_match('/^#([1-9][0-9]{0,17})$/D', $search, $match) ? (int) $match[1] : null;
            $people[$role.'s'] = (clone $query)->when($id, fn ($q) => $q->whereKey($id), fn ($q) => $q->where('name', 'like', '%'.$search.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($selected)->get())->unique('id');
        }
        $actor = $request->user('client');

        return [...$people, 'programme' => $module, 'users' => $users, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'canWork' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer'];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,planned,in_review,accepted,cancelled']])['filter'] ?? 'all';
        $audits = ComplianceAuditRun::where('client_module_id', $clientModule->id)->when($filter !== 'all', fn ($q) => $q->where('status', $filter))->latest('id')->paginate(20);

        return view('portal.audits.index', [...$this->shared($request, $clientModule), 'audits' => $audits, 'filter' => $filter]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $audit = $this->audits->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.audits.show', [$clientModule, $audit])->with('status', 'Internal audit planned.');
    }

    public function show(Request $request, ClientModule $clientModule, ComplianceAuditRun $audit)
    {
        $this->read($request, $clientModule, $audit);

        return view('portal.audits.show', [...$this->shared($request, $clientModule, [$audit->auditor_user_id, $audit->auditee_user_id]), 'audit' => $audit, 'findings' => $audit->findings()->orderBy('id')->paginate(20, ['*'], 'findings_page'), 'events' => $this->events($clientModule, 'internal_audit', $audit->id)->latest('id')->paginate(20, ['*'], 'history_page')]);
    }

    public function auditAction(Request $request, ClientModule $clientModule, ComplianceAuditRun $audit, string $action)
    {
        $this->read($request, $clientModule, $audit);
        $this->audits->action($clientModule, $request->user('client'), $audit, $action, $request->all());

        return redirect()->route('portal.audits.show', [$clientModule, $audit])->with('status', 'Audit decision recorded.');
    }

    public function findingIndex(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,outstanding,overdue,in_review,closed']])['filter'] ?? 'outstanding';
        $query = ComplianceFinding::where('client_module_id', $clientModule->id);
        $outstanding = (clone $query)->where('status', '!=', 'closed')->count();
        $overdue = (clone $query)->where('status', '!=', 'closed')->where('due_date', '<', today()->toDateString())->count();
        if (in_array($filter, ['outstanding', 'overdue'], true)) {
            $query->where('status', '!=', 'closed');
        } elseif ($filter !== 'all') {
            $query->where('status', $filter);
        }
        if ($filter === 'overdue') {
            $query->where('due_date', '<', today()->toDateString());
        }

        return view('portal.audits.findings', [...$this->shared($request, $clientModule), 'findings' => $query->orderBy('due_date')->orderBy('id')->paginate(20), 'filter' => $filter, 'outstanding' => $outstanding, 'overdue' => $overdue]);
    }

    public function findingStore(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $finding = $this->findings->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.findings.show', [$clientModule, $finding])->with('status', 'Finding and accountable action recorded.');
    }

    public function findingShow(Request $request, ClientModule $clientModule, ComplianceFinding $finding)
    {
        $this->read($request, $clientModule, $finding);

        return view('portal.audits.finding', [...$this->shared($request, $clientModule, [$finding->owner_user_id]), 'finding' => $finding, 'events' => $this->events($clientModule, 'corrective_action', $finding->id)->latest('id')->paginate(20, ['*'], 'history_page')]);
    }

    public function findingAction(Request $request, ClientModule $clientModule, ComplianceFinding $finding, string $action)
    {
        $this->read($request, $clientModule, $finding);
        $this->findings->action($clientModule, $request->user('client'), $finding, $action, $request->all());

        return redirect()->route('portal.findings.show', [$clientModule, $finding])->with('status', 'Corrective-action decision recorded.');
    }

    private function events(ClientModule $module, string $type, int $id)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', $type)->where('subject_id', $id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, ComplianceAuditRun $audit)
    {
        return DB::transaction(function () use ($request, $clientModule, $audit) {
            $clientModule = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $this->read($request, $clientModule, $audit);
            $audit->refresh();
            $findings = $audit->findings()->orderBy('id')->get();
            $history = DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where(fn ($q) => $q->where(fn ($q) => $q->where('subject_type', 'internal_audit')->where('subject_id', $audit->id))->orWhere(fn ($q) => $q->where('subject_type', 'corrective_action')->whereIn('subject_id', $findings->pluck('id'))))->orderBy('id')->get();

            return response()->json(['exported_at' => now()->toIso8601String(), 'description' => 'Point-in-time audit and corrective-action record; acceptance and effectiveness states are reported separately.', 'audit' => $audit, 'findings' => $findings, 'history' => $history])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="audit-'.$audit->id.'.json"');
        });
    }
}
