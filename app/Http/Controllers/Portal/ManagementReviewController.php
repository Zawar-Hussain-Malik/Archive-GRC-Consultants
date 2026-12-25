<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ManagementReview;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Reviews\ReviewInputs;
use App\Services\Compliance\Reviews\ReviewWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManagementReviewController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ReviewWorkflow $workflow, private ComplianceAccess $access) {}

    private function read(Request $request, ClientModule $module, ?ManagementReview $review = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($review) {
            abort_unless($review->client_id === $module->client_id && $review->client_module_id === $module->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, ?ManagementReview $review = null): array
    {
        $formValue = function (string $key, $fallback = '') use ($request) {
            $value = $request->old($key, $fallback);

            return is_scalar($value) || $value === null ? $value : $fallback;
        };
        $oldActions = $request->old('actions', $review?->data['actions'] ?? []);
        $actionRows = array_slice(array_values(array_map(fn ($row) => array_filter($row, fn ($value) => is_scalar($value) || $value === null), array_filter(is_array($oldActions) ? $oldActions : [], 'is_array'))), 0, 25);
        $active = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $choices = [];
        foreach (['chair', 'owner'] as $role) {
            $term = $request->query($role.'_search', '');
            abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
            $query = clone $active;
            if ($role === 'chair') {
                $query->where(fn ($q) => $q->where('role', 'account_owner')->orWhereExists(fn ($m) => $m->selectRaw('1')->from('client_module_members')->whereColumn('client_user_id', 'client_users.id')->where('client_module_id', $module->id)->where('role', 'approver')));
            }
            $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
            $selected = $role === 'chair' ? array_filter([$review?->chair_user_id, $formValue('chair_user_id', null)]) : array_filter(array_merge(array_column($review?->data['actions'] ?? [], 'owner_user_id'), array_column($actionRows, 'owner_user_id')));
            $choices[$role.'s'] = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($selected)->get())->unique('id');
        }
        $actor = $request->user('client');

        return [...$choices, 'actionRows' => $actionRows, 'formValue' => $formValue, 'programme' => $module, 'topics' => ReviewInputs::TOPICS, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor)];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,draft,in_review,approved,cancelled']])['filter'] ?? 'all';
        $reviews = ManagementReview::where('client_module_id', $clientModule->id)->when($filter !== 'all', fn ($q) => $q->where('status', $filter))->latest('id')->paginate(20);

        return view('portal.reviews.index', [...$this->shared($request, $clientModule), 'reviews' => $reviews, 'filter' => $filter]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $review = $this->workflow->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.reviews.show', [$clientModule, $review])->with('success', 'Management review planned with a dated input snapshot.');
    }

    public function show(Request $request, ClientModule $clientModule, ManagementReview $review)
    {
        $this->read($request, $clientModule, $review);
        $events = $this->events($clientModule, $review)->latest('id')->paginate(15, ['*'], 'history_page');
        $tasks = $review->tasks()->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->orderBy('review_action_number')->paginate(25, ['*'], 'tasks_page');

        return view('portal.reviews.show', [...$this->shared($request, $clientModule, $review), 'review' => $review, 'events' => $events, 'tasks' => $tasks]);
    }

    public function action(Request $request, ClientModule $clientModule, ManagementReview $review, string $action)
    {
        $this->read($request, $clientModule, $review);
        $this->workflow->action($clientModule, $request->user('client'), $review, $action, $request->all());

        return redirect()->route('portal.reviews.show', [$clientModule, $review])->with('success', 'Management-review action recorded.');
    }

    private function events(ClientModule $module, ManagementReview $review)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', 'management_review')->where('subject_id', $review->id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, ManagementReview $review)
    {
        return DB::transaction(function () use ($request, $clientModule, $review) {
            $clientModule = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $this->read($request, $clientModule, $review);
            $review->refresh();
            $tasks = $review->tasks()->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->orderBy('review_action_number')->get();
            $taskHistory = DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where('subject_type', 'task')->whereIn('subject_id', $tasks->pluck('id'))->orderBy('id')->get();

            return response()->json(['exported_at' => now()->utc()->toIso8601String(), 'description' => 'Saved review package and approval history; follow-ups show their current execution state separately from the original management decision.', 'review' => $review, 'followups' => $tasks->map(fn ($task) => [...$task->toArray(), 'due_date' => $task->due_date->toDateString()]), 'review_history' => $this->events($clientModule, $review)->orderBy('id')->get(), 'followup_history' => $taskHistory])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="management-review-'.$review->id.'.json"');
        });
    }
}
