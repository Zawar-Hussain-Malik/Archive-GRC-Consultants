<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AccessReviewPeriod;
use App\Models\AccessReviewScope;
use App\Models\AccessReviewSubmission;
use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Services\Compliance\AccessReviews\AccessReviewWorkflow;
use App\Services\Compliance\AccessReviews\AccessScopeWorkflow;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccessReviewsController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access, private AccessScopeWorkflow $profiles, private AccessReviewWorkflow $reviews) {}

    private function read(Request $request, ClientModule $module, ?AccessReviewScope $scope = null, ?AccessReviewPeriod $period = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($scope) {
            abort_unless($scope->client_id === $module->client_id && $scope->client_module_id === $module->id, 404);
        }
        if ($period) {
            abort_unless($period->scope_id === $scope?->id && $period->client_id === $module->client_id && $period->client_module_id === $module->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, ?AccessReviewScope $scope = null, ?AccessReviewPeriod $period = null): array
    {
        $formValue = function (string $key, $fallback = '') use ($request) {
            if (! is_scalar($fallback) && $fallback !== null) {
                $fallback = '';
            }
            $value = $request->old($key, $fallback);

            return is_scalar($value) || $value === null ? $value : $fallback;
        };
        $term = $request->query('owner_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $query = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
        $draft = $period?->draft ?? $period?->latestSubmission?->data ?? [];
        $rawRows = $request->old('rows', $draft['rows'] ?? [[]]);
        $rowRows = is_array($rawRows) ? array_values(array_filter(array_slice($rawRows, 0, 50), 'is_array')) : [[]];
        if (! $rowRows) {
            $rowRows = [[]];
        }
        $selected = array_filter([$scope?->latestRevision?->data['owner_user_id'] ?? null, $scope?->approvedRevision?->data['owner_user_id'] ?? null, $period?->owner_user_id, $period?->latestSubmission?->data['followup_owner_user_id'] ?? null, $formValue('owner_user_id', null), $formValue('followup_owner_user_id', null)]);
        $selected[] = $formValue('coverage_owner_user_id', $draft['coverage_owner_user_id'] ?? null);
        foreach ($rowRows as $index => $row) {
            $selected[] = $formValue('rows.'.$index.'.followup_owner_user_id', is_scalar($row['followup_owner_user_id'] ?? null) ? $row['followup_owner_user_id'] : null);
        }
        $selected = array_values(array_filter($selected, fn ($id) => is_scalar($id) && preg_match('/^[1-9][0-9]{0,17}$/D', (string) $id)));
        $users = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($selected)->get())->unique('id');
        $authorityTerm = $request->query('authority_search', '');
        abort_unless(is_string($authorityTerm) && mb_strlen($authorityTerm) <= 200, 422);
        $authorityExact = preg_match('/^#([1-9][0-9]{0,17})$/D', $authorityTerm, $match) ? (int) $match[1] : null;
        $authorityQuery = (clone $query)->where(fn ($q) => $q->where('role', 'account_owner')->orWhereIn('id', $module->members()->where('role', 'approver')->select('client_user_id')));
        $authorityIds = array_filter([$scope?->latestRevision?->data['authority_user_id'] ?? null, $scope?->approvedRevision?->data['authority_user_id'] ?? null, $formValue('authority_user_id', null)]);
        $authorities = (clone $authorityQuery)->when($authorityExact, fn ($q) => $q->whereKey($authorityExact), fn ($q) => $q->where('name', 'like', '%'.$authorityTerm.'%'))->orderBy('id')->limit(100)->get()->merge((clone $authorityQuery)->whereKey($authorityIds)->get())->unique('id');
        $actor = $request->user('client');

        return ['programme' => $module, 'users' => $users, 'authorities' => $authorities, 'draft' => $draft, 'rowRows' => $rowRows, 'formValue' => $formValue, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'canWork' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer'];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,draft,in_review,approved,active,paused,retired']])['filter'] ?? 'all';
        $scopes = AccessReviewScope::where('client_module_id', $clientModule->id)->with('approvedRevision')->when(in_array($filter, ['draft', 'in_review', 'approved']), fn ($q) => $q->where('status', $filter))->when(in_array($filter, ['active', 'paused', 'retired']), fn ($q) => $q->where('lifecycle', $filter))->latest('id')->paginate(20);
        $periods = AccessReviewPeriod::where('client_module_id', $clientModule->id)->currentSource()->whereIn('status', ['open', 'in_review']);

        return view('portal.access-reviews.index', [...$this->shared($request, $clientModule), 'access_scopes' => $scopes, 'filter' => $filter, 'outstanding' => (clone $periods)->count(), 'overdue' => (clone $periods)->where('due_at', '<=', now()->utc()->toDateTimeString())->count()]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $scope = $this->profiles->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.access-reviews.show', [$clientModule, $scope])->with('success', 'Access scope profile draft prepared for client review.');
    }

    public function show(Request $request, ClientModule $clientModule, AccessReviewScope $scope)
    {
        $this->read($request, $clientModule, $scope);

        return view('portal.access-reviews.show', [...$this->shared($request, $clientModule, $scope), 'scope' => $scope, 'periods' => $scope->periods()->with('scope', 'latestSubmission', 'revision')->latest('id')->paginate(20, ['*'], 'periods_page'), 'revisions' => $scope->revisions()->latest('number')->paginate(10, ['*'], 'revisions_page'), 'reviewed' => $scope->periods()->where('revision_id', $scope->approved_revision_id)->whereNotNull('approved_submission_id')->count(), 'events' => $this->events($clientModule, 'scope', $scope->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function action(Request $request, ClientModule $clientModule, AccessReviewScope $scope, string $action)
    {
        $this->read($request, $clientModule, $scope);
        $this->profiles->action($clientModule, $request->user('client'), $scope, $action, $request->all());

        return redirect()->route('portal.access-reviews.show', [$clientModule, $scope])->with('success', 'Access scope profile decision recorded. Actual assessments are reviewed separately.');
    }

    public function period(Request $request, ClientModule $clientModule, AccessReviewScope $scope, AccessReviewPeriod $period)
    {
        $this->read($request, $clientModule, $scope, $period);
        $followups = ComplianceTask::where('client_module_id', $clientModule->id)->whereIn('access_review_submission_id', $period->submissions()->select('id'))->latest('id')->paginate(15, ['*'], 'tasks_page');

        return view('portal.access-reviews.period', [...$this->shared($request, $clientModule, $scope, $period), 'scope' => $scope, 'period' => $period, 'current' => $scope->approved_revision_id === $period->revision_id, 'submissions' => $period->submissions()->latest('number')->paginate(15, ['*'], 'submissions_page'), 'followups' => $followups, 'events' => $this->events($clientModule, 'access_review_period', $period->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function periodAction(Request $request, ClientModule $clientModule, AccessReviewScope $scope, AccessReviewPeriod $period, string $action)
    {
        $this->read($request, $clientModule, $scope, $period);
        $this->reviews->action($clientModule, $request->user('client'), $scope, $period, $action, $request->all());

        return redirect()->route('portal.access-reviews.period', [$clientModule, $scope, $period])->with('success', 'Access scope assessment decision recorded.');
    }

    private function events(ClientModule $module, string $type, int $id)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', $type)->where('subject_id', $id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, AccessReviewScope $scope)
    {
        return DB::transaction(function () use ($request, $clientModule, $scope) {
            $clientModule = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $this->read($request, $clientModule, $scope);
            $scope->refresh();
            $periods = $scope->periods()->latest('id')->limit(100)->get();
            $results = AccessReviewSubmission::where('scope_id', $scope->id)->where('client_module_id', $clientModule->id);
            $selected = (clone $results)->latest('id')->limit(100)->get();
            $history = DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where(fn ($q) => $q->where(fn ($q) => $q->where('subject_type', 'scope')->where('subject_id', $scope->id))->orWhere(fn ($q) => $q->where('subject_type', 'access_review_period')->whereIn('subject_id', $periods->pluck('id'))));
            $tasks = ComplianceTask::where('client_module_id', $clientModule->id)->where('client_id', $clientModule->client_id)->where(fn ($q) => $q->whereIn('access_review_period_id', $periods->pluck('id'))->orWhereIn('access_review_submission_id', $selected->pluck('id')));

            return response()->json(['exported_at' => now()->utc()->toIso8601String(), 'description' => 'Approved scope facts and actual assessments are separate. Bounded immutable source content and decisions, with current task states; no overall compliance or risk acceptance claim.', 'scope' => $scope, 'approved_scope' => $scope->approvedRevision, 'revisions' => $scope->revisions()->latest('number')->limit(100)->get(), 'periods' => $periods, 'assessments' => $selected, 'current_tasks' => (clone $tasks)->latest('id')->limit(200)->get(), 'history' => (clone $history)->latest('id')->limit(500)->get(), 'coverage' => ['revisions_total' => $scope->revisions()->count(), 'revision_limit' => 100, 'periods_total' => $scope->periods()->count(), 'period_limit' => 100, 'assessments_total' => (clone $results)->count(), 'assessment_limit' => 100, 'tasks_for_selected_sources_total' => (clone $tasks)->count(), 'task_limit' => 200, 'history_for_selected_periods_total' => (clone $history)->count(), 'history_limit' => 500]])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="scope-'.$scope->id.'.json"');
        });
    }
}
