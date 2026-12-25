<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Models\SupplierRecord;
use App\Models\SupplierReviewPeriod;
use App\Models\SupplierReviewSubmission;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Suppliers\SupplierReviewWorkflow;
use App\Services\Compliance\Suppliers\SupplierWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierReviewsController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access, private SupplierWorkflow $profiles, private SupplierReviewWorkflow $reviews) {}

    private function read(Request $request, ClientModule $module, ?SupplierRecord $supplier = null, ?SupplierReviewPeriod $period = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($supplier) {
            abort_unless($supplier->client_id === $module->client_id && $supplier->client_module_id === $module->id, 404);
        }
        if ($period) {
            abort_unless($period->supplier_id === $supplier?->id && $period->client_id === $module->client_id && $period->client_module_id === $module->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, ?SupplierRecord $supplier = null, ?SupplierReviewPeriod $period = null): array
    {
        $formValue = function (string $key, $fallback = '') use ($request) {
            $value = $request->old($key, $fallback);

            return is_scalar($value) || $value === null ? $value : $fallback;
        };
        $term = $request->query('owner_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $query = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
        $selected = array_filter([$supplier?->latestRevision?->data['owner_user_id'] ?? null, $supplier?->approvedRevision?->data['owner_user_id'] ?? null, $period?->owner_user_id, $period?->latestSubmission?->data['followup_owner_user_id'] ?? null, $formValue('owner_user_id', null), $formValue('followup_owner_user_id', null)]);
        $users = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($selected)->get())->unique('id');
        $actor = $request->user('client');

        return ['programme' => $module, 'users' => $users, 'formValue' => $formValue, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'canWork' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer'];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,draft,in_review,approved,active,paused,retired']])['filter'] ?? 'all';
        $suppliers = SupplierRecord::where('client_module_id', $clientModule->id)->with('approvedRevision')->when(in_array($filter, ['draft', 'in_review', 'approved']), fn ($q) => $q->where('status', $filter))->when(in_array($filter, ['active', 'paused', 'retired']), fn ($q) => $q->where('lifecycle', $filter))->latest('id')->paginate(20);
        $periods = SupplierReviewPeriod::where('client_module_id', $clientModule->id)->currentSource()->whereIn('status', ['open', 'in_review']);

        return view('portal.suppliers.index', [...$this->shared($request, $clientModule), 'suppliers' => $suppliers, 'filter' => $filter, 'outstanding' => (clone $periods)->count(), 'overdue' => (clone $periods)->where('due_at', '<=', now()->utc()->toDateTimeString())->count()]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $supplier = $this->profiles->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.suppliers.show', [$clientModule, $supplier])->with('success', 'Supplier profile draft prepared for client review.');
    }

    public function show(Request $request, ClientModule $clientModule, SupplierRecord $supplier)
    {
        $this->read($request, $clientModule, $supplier);

        return view('portal.suppliers.show', [...$this->shared($request, $clientModule, $supplier), 'supplier' => $supplier, 'periods' => $supplier->periods()->with('supplier', 'latestSubmission', 'revision')->latest('id')->paginate(20, ['*'], 'periods_page'), 'revisions' => $supplier->revisions()->latest('number')->paginate(10, ['*'], 'revisions_page'), 'reviewed' => $supplier->periods()->where('revision_id', $supplier->approved_revision_id)->whereNotNull('approved_submission_id')->count(), 'events' => $this->events($clientModule, 'supplier', $supplier->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function action(Request $request, ClientModule $clientModule, SupplierRecord $supplier, string $action)
    {
        $this->read($request, $clientModule, $supplier);
        $this->profiles->action($clientModule, $request->user('client'), $supplier, $action, $request->all());

        return redirect()->route('portal.suppliers.show', [$clientModule, $supplier])->with('success', 'Supplier profile decision recorded. Actual assessments are reviewed separately.');
    }

    public function period(Request $request, ClientModule $clientModule, SupplierRecord $supplier, SupplierReviewPeriod $period)
    {
        $this->read($request, $clientModule, $supplier, $period);
        $followups = ComplianceTask::where('client_module_id', $clientModule->id)->whereIn('supplier_review_submission_id', $period->submissions()->select('id'))->latest('id')->paginate(15, ['*'], 'tasks_page');

        return view('portal.suppliers.period', [...$this->shared($request, $clientModule, $supplier, $period), 'supplier' => $supplier, 'period' => $period, 'current' => $supplier->approved_revision_id === $period->revision_id, 'submissions' => $period->submissions()->latest('number')->paginate(15, ['*'], 'submissions_page'), 'followups' => $followups, 'events' => $this->events($clientModule, 'supplier_review_period', $period->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function periodAction(Request $request, ClientModule $clientModule, SupplierRecord $supplier, SupplierReviewPeriod $period, string $action)
    {
        $this->read($request, $clientModule, $supplier, $period);
        $this->reviews->action($clientModule, $request->user('client'), $supplier, $period, $action, $request->all());

        return redirect()->route('portal.suppliers.period', [$clientModule, $supplier, $period])->with('success', 'Supplier assessment decision recorded.');
    }

    private function events(ClientModule $module, string $type, int $id)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', $type)->where('subject_id', $id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, SupplierRecord $supplier)
    {
        return DB::transaction(function () use ($request, $clientModule, $supplier) {
            $clientModule = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $this->read($request, $clientModule, $supplier);
            $supplier->refresh();
            $periods = $supplier->periods()->latest('id')->limit(100)->get();
            $results = SupplierReviewSubmission::where('supplier_id', $supplier->id)->where('client_module_id', $clientModule->id);
            $selected = (clone $results)->latest('id')->limit(100)->get();
            $history = DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where(fn ($q) => $q->where(fn ($q) => $q->where('subject_type', 'supplier')->where('subject_id', $supplier->id))->orWhere(fn ($q) => $q->where('subject_type', 'supplier_review_period')->whereIn('subject_id', $periods->pluck('id'))));
            $tasks = ComplianceTask::where('client_module_id', $clientModule->id)->where('client_id', $clientModule->client_id)->where(fn ($q) => $q->whereIn('supplier_review_period_id', $periods->pluck('id'))->orWhereIn('supplier_review_submission_id', $selected->pluck('id')));

            return response()->json(['exported_at' => now()->utc()->toIso8601String(), 'description' => 'Approved supplier facts and actual assessments are separate. Bounded immutable source content and decisions, with current task states; no overall compliance or risk acceptance claim.', 'supplier' => $supplier, 'approved_profile' => $supplier->approvedRevision, 'revisions' => $supplier->revisions()->latest('number')->limit(100)->get(), 'periods' => $periods, 'assessments' => $selected, 'current_tasks' => (clone $tasks)->latest('id')->limit(200)->get(), 'history' => (clone $history)->latest('id')->limit(500)->get(), 'coverage' => ['revisions_total' => $supplier->revisions()->count(), 'revision_limit' => 100, 'periods_total' => $supplier->periods()->count(), 'period_limit' => 100, 'assessments_total' => (clone $results)->count(), 'assessment_limit' => 100, 'tasks_for_selected_sources_total' => (clone $tasks)->count(), 'task_limit' => 200, 'history_for_selected_periods_total' => (clone $history)->count(), 'history_limit' => 500]])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="supplier-'.$supplier->id.'.json"');
        });
    }
}
