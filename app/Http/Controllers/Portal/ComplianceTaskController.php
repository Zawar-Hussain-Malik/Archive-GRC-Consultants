<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Models\EvidenceItem;
use App\Models\TaskSchedule;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Tasks\TaskCalendar;
use App\Services\Compliance\Tasks\TaskWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ComplianceTaskController extends Controller
{
    public function __construct(private RegisterGuard $guard, private TaskWorkflow $workflow, private ComplianceAccess $access) {}

    private function read(Request $request, ClientModule $module, $record = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($record) {
            abort_unless($record->client_module_id === $module->id && $record->client_id === $module->client_id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, $record = null): array
    {
        $term = $request->query('owner_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $query = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
        $users = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get();
        if ($record?->owner_user_id) {
            $users = $users->merge((clone $query)->whereKey($record->owner_user_id)->get())->unique('id');
        }
        $actor = $request->user('client');

        return ['programme' => $module, 'users' => $users, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'canWork' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer', 'calendar' => app(TaskCalendar::class)];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->query('filter', 'outstanding');
        abort_unless(is_string($filter) && in_array($filter, ['outstanding', 'overdue', 'in_review', 'completed', 'all'], true), 422);
        $base = ComplianceTask::where('client_module_id', $clientModule->id);
        $query = clone $base;
        match ($filter) {
            'outstanding' => $query->outstanding(),'overdue' => $query->overdue(),'in_review' => $query->currentSource()->where('status', 'in_review'),'completed' => $query->where('status', 'completed'),default => $query
        };
        if ($request->boolean('mine')) {
            $query->where('owner_user_id', $request->user('client')->id);
        }

        return view('portal.tasks.index', [...$this->shared($request, $clientModule), 'filter' => $filter, 'tasks' => $query->with('owner', 'evidenceItem', 'supplierPeriod.supplier', 'accessPeriod.scope', 'learningPeriod.requirement')->orderBy('due_at')->orderBy('id')->paginate(20), 'outstanding' => (clone $base)->outstanding()->count(), 'overdue' => (clone $base)->overdue()->count(), 'review' => (clone $base)->outstanding()->where('status', 'in_review')->count()]);
    }

    public function schedules(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);

        return view('portal.tasks.schedules', [...$this->shared($request, $clientModule), 'schedule' => null, 'schedules' => TaskSchedule::where('client_module_id', $clientModule->id)->latest('id')->paginate(20)]);
    }

    public function scheduleShow(Request $request, ClientModule $clientModule, TaskSchedule $schedule)
    {
        $this->read($request, $clientModule, $schedule);

        return view('portal.tasks.schedule', [...$this->shared($request, $clientModule, $schedule), 'schedule' => $schedule, 'history' => $schedule->revisions()->paginate(10), 'issued' => $schedule->tasks()->with('evidenceItem', 'owner')->orderByDesc('sequence')->paginate(10, ['*'], 'issued_page')]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $schedule = $this->workflow->saveSchedule($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.tasks.schedule', [$clientModule, $schedule])->with('success', 'Schedule saved and its initial task periods issued locally.');
    }

    public function update(Request $request, ClientModule $clientModule, TaskSchedule $schedule)
    {
        $this->read($request, $clientModule, $schedule);
        $this->workflow->saveSchedule($clientModule, $request->user('client'), $request->all(), $schedule);

        return redirect()->route('portal.tasks.schedule', [$clientModule, $schedule])->with('success', 'Schedule revised. Already issued tasks retain their own assignments and due dates.');
    }

    public function scheduleAction(Request $request, ClientModule $clientModule, TaskSchedule $schedule, string $action)
    {
        $this->read($request, $clientModule, $schedule);
        $this->workflow->scheduleAction($clientModule, $request->user('client'), $schedule, $action, $request->all());

        return redirect()->route('portal.tasks.schedule', [$clientModule, $schedule])->with('success', 'Schedule '.$action.' recorded. Existing task obligations remain visible.');
    }

    public function show(Request $request, ClientModule $clientModule, ComplianceTask $task)
    {
        $this->read($request, $clientModule, $task);
        $task->load('owner', 'evidenceItem', 'schedule');
        $term = $request->query('evidence_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
        $proof = EvidenceItem::where('client_module_id', $clientModule->id)->whereNotNull('approved_revision_id')->with('approvedRevision')->when($exact, fn ($q) => $q->where('approved_revision_id', $exact), fn ($q) => $q->when($term !== '', fn ($q) => $q->whereHas('approvedRevision', fn ($r) => $r->where('data->title', 'like', '%'.$term.'%'))))->limit(100)->get();

        return view('portal.tasks.show', [...$this->shared($request, $clientModule, $task), 'task' => $task, 'proof' => $proof, 'events' => DB::table('isms_events')->where('client_module_id', $clientModule->id)->where('subject_type', 'task')->where('subject_id', $task->id)->latest('id')->paginate(15)]);
    }

    public function action(Request $request, ClientModule $clientModule, ComplianceTask $task, string $action)
    {
        $this->read($request, $clientModule, $task);
        $this->workflow->action($clientModule, $request->user('client'), $task, $action, $request->all());

        return redirect()->route('portal.tasks.show', [$clientModule, $task])->with('success', 'Task decision recorded: '.$action.'.');
    }
}
