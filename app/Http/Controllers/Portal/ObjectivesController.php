<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Models\ObjectiveMeasurement;
use App\Models\ObjectivePeriod;
use App\Models\PerformanceObjective;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Metrics\MeasurementWorkflow;
use App\Services\Compliance\Metrics\ObjectiveWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ObjectivesController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access, private ObjectiveWorkflow $objectives, private MeasurementWorkflow $measurements) {}

    private function read(Request $request, ClientModule $module, ?PerformanceObjective $objective = null, ?ObjectivePeriod $period = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($objective) {
            abort_unless($objective->client_id === $module->client_id && $objective->client_module_id === $module->id, 404);
        }
        if ($period) {
            abort_unless($period->objective_id === $objective?->id && $period->client_id === $module->client_id && $period->client_module_id === $module->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, ?PerformanceObjective $objective = null, ?ObjectivePeriod $period = null): array
    {
        $formValue = function (string $key, $fallback = '') use ($request) {
            $value = $request->old($key, $fallback);

            return is_scalar($value) || $value === null ? $value : $fallback;
        };
        $term = $request->query('owner_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $query = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
        $selected = array_filter([$objective?->owner_user_id, $period?->owner_user_id, $period?->latestMeasurement?->data['followup_owner_user_id'] ?? null, $formValue('owner_user_id', null), $formValue('followup_owner_user_id', null)]);
        $users = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($selected)->get())->unique('id');
        $actor = $request->user('client');

        return ['programme' => $module, 'users' => $users, 'formValue' => $formValue, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'canWork' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer'];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,draft,in_review,active,paused,retired']])['filter'] ?? 'all';
        $objectives = PerformanceObjective::where('client_module_id', $clientModule->id)->when($filter !== 'all', fn ($q) => $q->where('status', $filter))->latest('id')->paginate(20);
        $periods = ObjectivePeriod::where('client_module_id', $clientModule->id);

        return view('portal.objectives.index', [...$this->shared($request, $clientModule), 'objectives' => $objectives, 'filter' => $filter, 'outstanding' => (clone $periods)->whereIn('status', ['open', 'in_review'])->count(), 'overdue' => (clone $periods)->whereIn('status', ['open', 'in_review'])->where('due_at', '<=', now()->utc()->toDateTimeString())->count()]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $objective = $this->objectives->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.objectives.show', [$clientModule, $objective])->with('success', 'Objective draft prepared for target and method review.');
    }

    public function show(Request $request, ClientModule $clientModule, PerformanceObjective $objective)
    {
        $this->read($request, $clientModule, $objective);

        return view('portal.objectives.show', [...$this->shared($request, $clientModule, $objective), 'objective' => $objective, 'periods' => $objective->periods()->with('latestMeasurement')->orderByDesc('sequence')->paginate(20, ['*'], 'periods_page'), 'reviewed' => $objective->periods()->whereNotNull('approved_measurement_id')->count(), 'events' => $this->events($clientModule, 'objective', $objective->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function action(Request $request, ClientModule $clientModule, PerformanceObjective $objective, string $action)
    {
        $this->read($request, $clientModule, $objective);
        $this->objectives->action($clientModule, $request->user('client'), $objective, $action, $request->all());

        return redirect()->route('portal.objectives.show', [$clientModule, $objective])->with('success', 'Objective decision recorded.');
    }

    public function period(Request $request, ClientModule $clientModule, PerformanceObjective $objective, ObjectivePeriod $period)
    {
        $this->read($request, $clientModule, $objective, $period);
        $followups = ComplianceTask::where('client_module_id', $clientModule->id)->whereIn('objective_measurement_id', $period->measurements()->select('id'))->orderByDesc('id')->paginate(15, ['*'], 'tasks_page');

        return view('portal.objectives.period', [...$this->shared($request, $clientModule, $objective, $period), 'objective' => $objective, 'period' => $period, 'measurements' => $period->measurements()->latest('number')->paginate(15, ['*'], 'results_page'), 'followups' => $followups, 'events' => $this->events($clientModule, 'objective_period', $period->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function periodAction(Request $request, ClientModule $clientModule, PerformanceObjective $objective, ObjectivePeriod $period, string $action)
    {
        $this->read($request, $clientModule, $objective, $period);
        $this->measurements->action($clientModule, $request->user('client'), $objective, $period, $action, $request->all());

        return redirect()->route('portal.objectives.period', [$clientModule, $objective, $period])->with('success', 'Measurement decision recorded.');
    }

    private function events(ClientModule $module, string $type, int $id)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', $type)->where('subject_id', $id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, PerformanceObjective $objective)
    {
        return DB::transaction(function () use ($request, $clientModule, $objective) {
            $clientModule = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $this->read($request, $clientModule, $objective);
            $objective->refresh();
            $periods = $objective->periods()->orderByDesc('sequence')->limit(100)->get();
            $results = ObjectiveMeasurement::where('objective_id', $objective->id)->where('client_module_id', $clientModule->id)->latest('id')->limit(100)->get();
            $history = DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where(fn ($q) => $q->where(fn ($q) => $q->where('subject_type', 'objective')->where('subject_id', $objective->id))->orWhere(fn ($q) => $q->where('subject_type', 'objective_period')->whereIn('subject_id', $periods->pluck('id'))));
            $tasks = ComplianceTask::where('client_module_id', $clientModule->id)->where('client_id', $clientModule->client_id)->where(fn ($q) => $q->whereIn('objective_period_id', $periods->pluck('id'))->orWhereIn('objective_measurement_id', $results->pluck('id')))->latest('id')->limit(200)->get();

            return response()->json(['exported_at' => now()->utc()->toIso8601String(), 'description' => 'Frozen definition and bounded measurement history, with current task states. Met/missed describes reviewed observations only; absent or withdrawn results are not achieved.', 'objective' => $objective, 'periods' => $periods, 'measurements' => $results, 'current_tasks' => $tasks, 'history' => (clone $history)->latest('id')->limit(500)->get(), 'coverage' => ['periods_total' => $objective->periods()->count(), 'period_limit' => 100, 'measurements_total' => ObjectiveMeasurement::where('objective_id', $objective->id)->count(), 'measurement_limit' => 100, 'history_for_selected_periods_total' => (clone $history)->count(), 'history_limit' => 500, 'task_limit' => 200]])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="objective-'.$objective->id.'.json"');
        });
    }
}
