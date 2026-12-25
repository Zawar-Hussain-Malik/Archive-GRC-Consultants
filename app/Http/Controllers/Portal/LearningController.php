<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Models\LearningPeriod;
use App\Models\LearningRequirement;
use App\Models\LearningSubmission;
use App\Models\ProgrammeDocument;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Learning\LearningRequirementWorkflow;
use App\Services\Compliance\Learning\LearningSource;
use App\Services\Compliance\Learning\LearningWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LearningController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access, private LearningRequirementWorkflow $profiles, private LearningWorkflow $reviews) {}

    private function read(Request $request, ClientModule $module, ?LearningRequirement $requirement = null, ?LearningPeriod $period = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($requirement) {
            abort_unless($requirement->client_id === $module->client_id && $requirement->client_module_id === $module->id, 404);
        }
        if ($period) {
            abort_unless($period->requirement_id === $requirement?->id && $period->client_id === $module->client_id && $period->client_module_id === $module->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, ?LearningRequirement $requirement = null, ?LearningPeriod $period = null): array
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
        $selected = array_filter([$requirement?->latestRevision?->data['owner_user_id'] ?? null, $requirement?->approvedRevision?->data['owner_user_id'] ?? null, $period?->owner_user_id, $period?->latestSubmission?->data['followup_owner_user_id'] ?? null, $formValue('owner_user_id', null), $formValue('followup_owner_user_id', null)]);
        $selected[] = $formValue('followup_owner_user_id', $draft['followup_owner_user_id'] ?? null);
        $selected = array_values(array_filter($selected, fn ($id) => is_scalar($id) && preg_match('/^[1-9][0-9]{0,17}$/D', (string) $id)));
        $users = (clone $query)->when($exact, fn ($q) => $q->whereKey($exact), fn ($q) => $q->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($selected)->get())->unique('id');
        $authorityTerm = $request->query('authority_search', '');
        abort_unless(is_string($authorityTerm) && mb_strlen($authorityTerm) <= 200, 422);
        $authorityExact = preg_match('/^#([1-9][0-9]{0,17})$/D', $authorityTerm, $match) ? (int) $match[1] : null;
        $authorityQuery = (clone $query)->where(fn ($q) => $q->where('role', 'account_owner')->orWhereIn('id', $module->members()->where('role', 'approver')->select('client_user_id')));
        $authorityIds = array_filter([$requirement?->latestRevision?->data['authority_user_id'] ?? null, $requirement?->approvedRevision?->data['authority_user_id'] ?? null, $formValue('authority_user_id', null)]);
        $authorities = (clone $authorityQuery)->when($authorityExact, fn ($q) => $q->whereKey($authorityExact), fn ($q) => $q->where('name', 'like', '%'.$authorityTerm.'%'))->orderBy('id')->limit(100)->get()->merge((clone $authorityQuery)->whereKey($authorityIds)->get())->unique('id');
        $participantTerm = $request->query('participant_search', '');
        abort_unless(is_string($participantTerm) && mb_strlen($participantTerm) <= 200, 422);
        $participantExact = preg_match('/^#([1-9][0-9]{0,17})$/D', $participantTerm, $match) ? (int) $match[1] : null;
        $participantIds = array_filter([$requirement?->latestRevision?->data['participant_user_id'] ?? null, $requirement?->approvedRevision?->data['participant_user_id'] ?? null, $formValue('participant_user_id', null)]);
        $participants = (clone $query)->when($participantExact, fn ($q) => $q->whereKey($participantExact), fn ($q) => $q->where('name', 'like', '%'.$participantTerm.'%'))->orderBy('id')->limit(100)->get()->merge((clone $query)->whereKey($participantIds)->get())->unique('id');
        $policyTerm = $request->query('policy_search', '');
        abort_unless(is_string($policyTerm) && mb_strlen($policyTerm) <= 200, 422);
        $policyExact = preg_match('/^#([1-9][0-9]{0,17})$/D', $policyTerm, $match) ? (int) $match[1] : null;
        $policyQuery = ProgrammeDocument::where('client_module_id', $module->id)->whereIn('template_code', LearningSource::POLICY_TYPES)->whereNotNull('approved_revision_id')->with('approvedRevision');
        $policyIds = array_filter([$requirement?->latestRevision?->document_id, $requirement?->approvedRevision?->document_id, $formValue('policy_document_id', null)]);
        $policies = (clone $policyQuery)->when($policyExact, fn ($q) => $q->whereKey($policyExact), fn ($q) => $q->where('title', 'like', '%'.$policyTerm.'%'))->orderBy('id')->limit(100)->get()->merge((clone $policyQuery)->whereKey($policyIds)->get())->unique('id');
        $actor = $request->user('client');

        return ['programme' => $module, 'users' => $users, 'authorities' => $authorities, 'participants' => $participants, 'policies' => $policies, 'draft' => $draft, 'formValue' => $formValue, 'canEdit' => $this->access->canEdit($module, $actor), 'canApprove' => $this->access->canApprove($module, $actor), 'canWork' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer'];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $filter = $request->validate(['filter' => ['nullable', 'in:all,draft,in_review,approved,active,paused,retired']])['filter'] ?? 'all';
        $requirements = LearningRequirement::where('client_module_id', $clientModule->id)->with('approvedRevision')->when(in_array($filter, ['draft', 'in_review', 'approved']), fn ($q) => $q->where('status', $filter))->when(in_array($filter, ['active', 'paused', 'retired']), fn ($q) => $q->where('lifecycle', $filter))->latest('id')->paginate(20);
        $periods = LearningPeriod::where('client_module_id', $clientModule->id)->currentSource()->whereIn('status', ['open', 'in_review']);

        return view('portal.learning.index', [...$this->shared($request, $clientModule), 'requirements' => $requirements, 'filter' => $filter, 'outstanding' => (clone $periods)->count(), 'overdue' => (clone $periods)->where('due_at', '<=', now()->utc()->toDateTimeString())->count()]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $requirement = $this->profiles->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.learning.show', [$clientModule, $requirement])->with('success', 'Learning requirement profile draft prepared for client review.');
    }

    public function show(Request $request, ClientModule $clientModule, LearningRequirement $requirement)
    {
        $this->read($request, $clientModule, $requirement);

        return view('portal.learning.show', [...$this->shared($request, $clientModule, $requirement), 'requirement' => $requirement, 'periods' => $requirement->periods()->with('requirement', 'latestSubmission', 'revision')->latest('id')->paginate(20, ['*'], 'periods_page'), 'revisions' => $requirement->revisions()->latest('number')->paginate(10, ['*'], 'revisions_page'), 'reviewed' => $requirement->periods()->where('revision_id', $requirement->approved_revision_id)->currentSource()->whereNotNull('approved_submission_id')->count(), 'events' => $this->events($clientModule, 'requirement', $requirement->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function action(Request $request, ClientModule $clientModule, LearningRequirement $requirement, string $action)
    {
        $this->read($request, $clientModule, $requirement);
        $this->profiles->action($clientModule, $request->user('client'), $requirement, $action, $request->all());

        return redirect()->route('portal.learning.show', [$clientModule, $requirement])->with('success', 'Learning requirement profile decision recorded. Actual assessments are reviewed separately.');
    }

    public function period(Request $request, ClientModule $clientModule, LearningRequirement $requirement, LearningPeriod $period)
    {
        $this->read($request, $clientModule, $requirement, $period);
        $followups = ComplianceTask::where('client_module_id', $clientModule->id)->whereIn('learning_submission_id', $period->submissions()->select('id'))->latest('id')->paginate(15, ['*'], 'tasks_page');

        return view('portal.learning.period', [...$this->shared($request, $clientModule, $requirement, $period), 'requirement' => $requirement, 'period' => $period, 'current' => $requirement->approved_revision_id === $period->revision_id && $period->revision()->currentSource()->exists(), 'submissions' => $period->submissions()->latest('number')->paginate(15, ['*'], 'submissions_page'), 'followups' => $followups, 'events' => $this->events($clientModule, 'learning_period', $period->id)->latest('id')->paginate(15, ['*'], 'history_page')]);
    }

    public function periodAction(Request $request, ClientModule $clientModule, LearningRequirement $requirement, LearningPeriod $period, string $action)
    {
        $this->read($request, $clientModule, $requirement, $period);
        $this->reviews->action($clientModule, $request->user('client'), $requirement, $period, $action, $request->all());

        return redirect()->route('portal.learning.period', [$clientModule, $requirement, $period])->with('success', 'Learning requirement assessment decision recorded.');
    }

    private function events(ClientModule $module, string $type, int $id)
    {
        return DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', $type)->where('subject_id', $id);
    }

    public function snapshot(Request $request, ClientModule $clientModule, LearningRequirement $requirement)
    {
        return DB::transaction(function () use ($request, $clientModule, $requirement) {
            $clientModule = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $this->read($request, $clientModule, $requirement);
            $requirement->refresh();
            $periods = $requirement->periods()->with('acknowledgement')->latest('id')->limit(100)->get();
            $results = LearningSubmission::where('requirement_id', $requirement->id)->where('client_module_id', $clientModule->id);
            $selected = (clone $results)->latest('id')->limit(100)->get();
            $history = DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where(fn ($q) => $q->where(fn ($q) => $q->where('subject_type', 'requirement')->where('subject_id', $requirement->id))->orWhere(fn ($q) => $q->where('subject_type', 'learning_period')->whereIn('subject_id', $periods->pluck('id'))));
            $tasks = ComplianceTask::where('client_module_id', $clientModule->id)->where('client_id', $clientModule->client_id)->where(fn ($q) => $q->whereIn('learning_period_id', $periods->pluck('id'))->orWhereIn('learning_submission_id', $selected->pluck('id')));

            return response()->json(['exported_at' => now()->utc()->toIso8601String(), 'description' => 'Approved person/role requirements, actual participation, assessment and acknowledgement are separate. Bounded immutable source content and decisions, with current task states; no overall compliance or risk acceptance claim.', 'requirement' => $requirement, 'approved_requirement' => $requirement->approvedRevision, 'revisions' => $requirement->revisions()->latest('number')->limit(100)->get(), 'periods' => $periods, 'assessments' => $selected, 'current_tasks' => (clone $tasks)->latest('id')->limit(200)->get(), 'history' => (clone $history)->latest('id')->limit(500)->get(), 'coverage' => ['revisions_total' => $requirement->revisions()->count(), 'revision_limit' => 100, 'periods_total' => $requirement->periods()->count(), 'period_limit' => 100, 'assessments_total' => (clone $results)->count(), 'assessment_limit' => 100, 'tasks_for_selected_sources_total' => (clone $tasks)->count(), 'task_limit' => 200, 'history_for_selected_periods_total' => (clone $history)->count(), 'history_limit' => 500]])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="learning-'.$requirement->id.'.json"');
        });
    }
}
