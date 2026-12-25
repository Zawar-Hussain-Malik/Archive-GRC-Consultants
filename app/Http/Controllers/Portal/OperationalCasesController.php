<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\OperationalCase;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Operations\OperationFields;
use App\Services\Compliance\Operations\OperationWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationalCasesController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access, private OperationWorkflow $workflow) {}

    private function read(Request $request, ClientModule $module, string $kind, ?OperationalCase $case = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001' && isset(OperationFields::KINDS[$kind]), 404);
        if ($case) {
            abort_unless($case->client_id === $module->client_id && $case->client_module_id === $module->id && $case->kind === $kind, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, string $kind, ?OperationalCase $case = null): array
    {
        $value = function ($key, $fallback = '') use ($request) {
            if (! is_scalar($fallback) && $fallback !== null) {
                $fallback = '';
            }
            $old = $request->old($key, $fallback);

            return is_scalar($old) || $old === null ? $old : $fallback;
        };
        $users = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $authorities = (clone $users)->where(fn ($q) => $q->where('role', 'account_owner')->orWhereIn('id', $module->members()->where('role', 'approver')->select('client_user_id')));
        $search = function ($query, $key, array $selected) use ($request, $value) {
            $term = $request->query($key, '');
            abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
            $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
            $ids = array_filter(array_merge($selected, [$value('owner_user_id'), $value('authority_user_id'), $value('followup_owner_user_id')]), fn ($id) => is_scalar($id) && preg_match('/^[1-9][0-9]{0,17}$/D', (string) $id));

            return (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($ids)->get())->unique('id');
        };
        $actor = $request->user('client');

        return ['programme' => $module, 'kind' => $kind, 'kindLabel' => OperationFields::KINDS[$kind], 'kinds' => OperationFields::KINDS, 'record' => $case, 'formValue' => $value, 'people' => $search($users, 'owner_search', [$case?->owner_user_id, $case?->latestRevision?->data['fields']['followup_owner_user_id'] ?? null]), 'authorities' => $search($authorities, 'authority_search', [$case?->authority_user_id]), 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'isOwner' => $case && $actor->id === $case->owner_user_id && $actor->role !== 'viewer' && $module->access_status === 'granted' && $module->client->status !== 'archived', 'isAuthority' => $case && $actor->id === $case->authority_user_id && $this->access->canApprove($module, $actor)];
    }

    public function index(Request $request, ClientModule $clientModule, string $kind)
    {
        $this->read($request, $clientModule, $kind);
        $filter = $request->query('filter', 'all');
        abort_unless(is_string($filter) && in_array($filter, ['all', 'open', 'in_review', 'active', 'result_review', 'closed', 'withdrawn', 'cancelled'], true), 422);
        $query = OperationalCase::where('client_module_id', $clientModule->id)->where('client_id', $clientModule->client_id)->where('kind', $kind)->with('approvedRequest');

        return view('portal.operations.index', [...$this->shared($request, $clientModule, $kind), 'filter' => $filter, 'records' => $query->when($filter !== 'all', fn ($q) => $q->where('status', $filter))->latest('id')->paginate(15)]);
    }

    public function store(Request $request, ClientModule $clientModule, string $kind)
    {
        $this->read($request, $clientModule, $kind);
        $case = $this->workflow->create($clientModule, $request->user('client'), $kind, $request->all());

        return redirect()->route('portal.operations.show', [$clientModule, $kind, $case])->with('status', 'Operating request draft saved. Submit the saved facts for review when complete.');
    }

    public function show(Request $request, ClientModule $clientModule, string $kind, OperationalCase $operationalCase)
    {
        $this->read($request, $clientModule, $kind, $operationalCase);

        return view('portal.operations.show', [...$this->shared($request, $clientModule, $kind, $operationalCase), 'latest' => $operationalCase->latestRevision, 'revisions' => $operationalCase->revisions()->latest('number')->paginate(10, ['*'], 'revisions_page'), 'decisions' => $operationalCase->decisions()->latest('id')->paginate(15, ['*'], 'decisions_page'), 'tasks' => $operationalCase->tasks()->latest('id')->paginate(10, ['*'], 'tasks_page'), 'events' => $this->events($clientModule, $operationalCase)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function action(Request $request, ClientModule $clientModule, string $kind, OperationalCase $operationalCase, string $action)
    {
        $this->read($request, $clientModule, $kind, $operationalCase);
        $this->workflow->action($clientModule, $request->user('client'), $operationalCase, $action, $request->all());

        return redirect()->route('portal.operations.show', [$clientModule, $kind, $operationalCase])->with('status', 'Operating record action saved with history.');
    }

    private function events(ClientModule $module, OperationalCase $case)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', 'operational_case')->where('subject_id', $case->id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, string $kind, OperationalCase $operationalCase)
    {
        $this->read($request, $clientModule, $kind, $operationalCase);
        $queries = ['revisions' => [$operationalCase->revisions(), 100], 'decisions' => [$operationalCase->decisions(), 200], 'tasks' => [$operationalCase->tasks(), 200], 'history' => [$this->events($clientModule, $operationalCase), 500]];
        $data = ['exported_at' => now()->utc()->toIso8601String(), 'description' => 'Private bounded operating record and current follow-ups. Request approval, actual results and exception effectiveness are separate. This is not a certification pack.', 'record' => $operationalCase->toArray(), 'effective_status' => $operationalCase->effectiveStatus(), 'approved_request' => $operationalCase->approvedRequest?->toArray(), 'latest_approved_closure' => $operationalCase->closedRevision?->toArray()];
        $data['approved_request_decision'] = $operationalCase->approved_request_id ? $operationalCase->decisions()->where('revision_id', $operationalCase->approved_request_id)->where('action', 'approve')->orderBy('id')->first()?->toArray() : null;
        $data['approved_closure_decision'] = $operationalCase->closed_revision_id ? $operationalCase->decisions()->where('revision_id', $operationalCase->closed_revision_id)->where('action', 'approve')->orderBy('id')->first()?->toArray() : null;
        foreach ($queries as $key => [$query, $limit]) {
            $total = (clone $query)->count();
            $data[$key] = $query->latest('id')->limit($limit)->get();
            $data['coverage'][$key] = ['total' => $total, 'limit' => $limit, 'truncated' => $total > $limit];
        }

        return response()->json($data)->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="operating-'.$operationalCase->id.'.json"');
    }
}
