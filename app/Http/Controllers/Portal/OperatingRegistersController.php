<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\IsmsRecord;
use App\Models\IsmsRevision;
use App\Models\ProgrammeDocument;
use App\Models\RiskMethod;
use App\Models\SoaWorkspace;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RecordWorkflow;
use App\Services\Compliance\Registers\RegisterFields;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Registers\RiskDecisions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperatingRegistersController extends Controller
{
    public function __construct(private RegisterGuard $guard, private RecordWorkflow $workflow, private RiskDecisions $decisions, private ComplianceAccess $access) {}

    private function nested(Request $request, ClientModule $module, ?IsmsRecord $record = null, ?string $kind = null): void
    {
        $this->guard->read($module, $request->user('client'));
        if ($record) {
            abort_unless($record->client_module_id === $module->id && $record->client_id === $module->client_id && $record->kind === $kind, 404);
        }
    }

    private function shared(Request $request, ClientModule $module): array
    {
        abort_unless(is_string($request->query('owner_search', '')) && mb_strlen($request->query('owner_search', '')) <= 200, 422);
        $method = RiskMethod::where('client_module_id', $module->id)->latest('number')->first();
        $sources = null;
        $sourceMessage = null;
        try {
            $sources = $this->guard->sources($module);
        } catch (\Throwable) {
            $sourceMessage = 'Approve current company and matching ISO context before preparing registers.';
        }
        $methodReady = false;
        if ($method) {
            try {
                $this->guard->method($module);
                $methodReady = true;
            } catch (\Throwable) {
            }
        }

        return ['programme' => $module, 'users' => $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor'])->when(request()->query('owner_search'), fn ($q) => $q->where('name', 'like', '%'.mb_substr((string) request()->query('owner_search'), 0, 200).'%'))->limit(100)->get(), 'canEdit' => $this->access->canEdit($module, $request->user('client')), 'canApprove' => $this->access->canApprove($module, $request->user('client')), 'sources' => $sources, 'sourceMessage' => $sourceMessage, 'method' => $method, 'methodReady' => $methodReady, 'kinds' => IsmsRecord::KINDS, 'guard' => $this->guard];
    }

    public function index(Request $request, ClientModule $clientModule, string $kind = 'assets')
    {
        $this->nested($request, $clientModule);

        return view('portal.registers.index', [...$this->shared($request, $clientModule), 'kind' => $kind, 'records' => IsmsRecord::where('client_module_id', $clientModule->id)->where('kind', $kind)->with('latestRevision', 'approvedRevision')->latest('id')->paginate(20), 'methodDocument' => ProgrammeDocument::where('client_module_id', $clientModule->id)->where('template_code', 'risk_methodology')->with('approvedRevision.approval')->first(), 'fields' => RegisterFields::fields($kind), 'ratings' => RegisterFields::ratings($kind), 'choices' => $this->choices($clientModule)]);
    }

    private function choices(ClientModule $module, ?IsmsRecord $record = null): array
    {
        $term = request()->query('reference_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $selected = $record?->latestRevision?->data['fields'] ?? [];
        $keep = array_values(array_unique([...($selected['asset_ids'] ?? []), ...array_filter([$selected['parent_id'] ?? null, $selected['related_record_id'] ?? null])]));
        $choices = [];
        foreach (['assets', 'risks', 'treatments'] as $kind) {
            $query = IsmsRecord::where('client_module_id', $module->id)->where('kind', $kind)->whereNotNull('approved_revision_id')->with('approvedRevision')->select(['id', 'client_module_id', 'kind', 'approved_revision_id']);
            $matching = (clone $query)->when($term !== '', fn ($q) => $q->whereHas('approvedRevision', fn ($revision) => $revision->where('data->fields->title', 'like', '%'.$term.'%')))->orderBy('id')->limit(100)->get();
            $retained = $keep ? (clone $query)->whereIn('id', $keep)->limit(102)->get() : collect();
            $choices[$kind] = $matching->merge($retained)->unique('id')->values();
        }
        $choices['controls'] = SoaWorkspace::where('client_module_id', $module->id)->first()?->entries()->limit(293)->get() ?? collect();

        return $choices;
    }

    public function store(Request $request, ClientModule $clientModule, string $kind)
    {
        $this->nested($request, $clientModule);
        $record = $this->workflow->save($clientModule, $request->user('client'), $kind, $request->all());

        return redirect()->route('portal.registers.show', [$clientModule, $kind, $record])->with('success', 'Draft record saved for review.');
    }

    public function update(Request $request, ClientModule $clientModule, string $kind, IsmsRecord $record)
    {
        $this->nested($request, $clientModule, $record, $kind);
        $this->workflow->save($clientModule, $request->user('client'), $kind, $request->all(), $record);

        return back()->with('success', 'New draft revision saved; earlier approvals preserved.');
    }

    public function show(Request $request, ClientModule $clientModule, string $kind, IsmsRecord $record)
    {
        $this->nested($request, $clientModule, $record, $kind);
        $record->load('latestRevision', 'approvedRevision');
        $stale = false;
        try {
            $this->guard->current($clientModule, $record->latestRevision->data);
        } catch (\Throwable) {
            $stale = true;
        }
        $parent = $record->parent_id ? IsmsRecord::whereKey($record->parent_id)->where('client_module_id', $clientModule->id)->with('approvedRevision')->first() : null;
        $riskDependency = collect($record->latestRevision->data['dependencies'])->firstWhere('relation', 'risk');
        $pinnedRiskOwner = $riskDependency ? IsmsRevision::whereKey($riskDependency['revision_id'])->where('client_id', $clientModule->client_id)->first()?->data['fields']['owner_user_id'] : null;

        return view('portal.registers.show', [...$this->shared($request, $clientModule), 'record' => $record, 'kind' => $kind, 'fields' => RegisterFields::fields($kind), 'ratings' => RegisterFields::ratings($kind), 'choices' => $this->choices($clientModule, $record), 'stale' => $stale, 'parent' => $parent, 'pinnedRiskOwner' => $pinnedRiskOwner, 'history' => $record->revisions()->paginate(10, ['*'], 'history_page'), 'events' => DB::table('isms_events')->where('client_module_id', $clientModule->id)->where('subject_type', 'record')->where('subject_id', $record->id)->latest('id')->paginate(15, ['*'], 'events_page'), 'acceptances' => DB::table('risk_acceptances')->leftJoin('risk_acceptance_decisions', 'risk_acceptance_decisions.acceptance_id', '=', 'risk_acceptances.id')->leftJoin('client_users as authority', 'authority.id', '=', 'risk_acceptances.authority_id')->where('risk_acceptances.risk_id', $record->id)->select(['risk_acceptances.*', 'authority.name as authority_name', 'risk_acceptance_decisions.actor_name as decision_actor_name', 'risk_acceptance_decisions.reason as decision_reason', 'risk_acceptance_decisions.created_at as decision_at', 'risk_acceptance_decisions.decision as authority_decision'])->orderByDesc('risk_acceptances.id')->paginate(10, ['*'], 'acceptance_page'), 'decisionService' => $this->decisions, 'progress' => DB::table('treatment_updates')->where('record_id', $record->id)->latest('id')->limit(20)->get(), 'observations' => IsmsRecord::where('client_module_id', $clientModule->id)->where('kind', 'observations')->whereHas('approvedRevision', fn ($q) => $q->where('data->fields->parent_id', $record->id))->whereNotNull('approved_revision_id')->with('approvedRevision')->paginate(10, ['*'], 'observation_page')]);
    }

    public function method(Request $request, ClientModule $clientModule)
    {
        $this->nested($request, $clientModule);
        // Service locks and authorises before accepting business values.
        abort_unless($this->access->canApprove($clientModule, $request->user('client')), 403);
        $data = $request->validate(['company_revision_id' => ['required', 'integer'], 'activation_id' => ['required', 'integer'], 'document_revision_id' => ['required', 'integer'], 'document_hash' => ['required', 'string', 'size:64'], 'expected_method_id' => ['required', 'integer', 'min:0'], 'low_max' => ['required', 'integer', 'min:1', 'max:23'], 'medium_max' => ['required', 'integer', 'gt:low_max', 'max:24'], 'review_months' => ['required', 'integer', 'min:1', 'max:36'], 'acceptance_authority_user_id' => ['required', 'integer'], 'change_reason' => ['required', 'string', 'max:2000'], 'confirm' => ['accepted']]);
        $this->workflow->method($clientModule, $request->user('client'), $data);

        return back()->with('success', 'Operational criteria explicitly approved against the reviewed methodology. Existing assessments are retained for reassessment.');
    }

    public function decide(Request $request, ClientModule $clientModule, string $kind, IsmsRecord $record, string $action)
    {
        $this->nested($request, $clientModule, $record, $kind);
        $data = $request->validate(['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => [$action === 'return' ? 'sometimes' : 'accepted'], 'reason' => [$action === 'return' ? 'required' : 'nullable', 'string', 'max:2000']]);
        $this->workflow->decide($clientModule, $record, $request->user('client'), $data, $action);

        return back()->with('success', 'Exact record revision '.$action.' recorded.');
    }

    public function progress(Request $request, ClientModule $clientModule, IsmsRecord $record)
    {
        $this->nested($request, $clientModule, $record, 'treatments');
        $data = $request->validate(['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'execution_state' => ['required', 'in:in_progress,implemented'], 'evidence_reference' => ['required_if:execution_state,implemented', 'nullable', 'string', 'max:5000'], 'observed_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'notes' => ['required', 'string', 'max:5000'], 'confirm' => ['accepted']]);
        $this->decisions->progress($clientModule, $record, $request->user('client'), $data);

        return back()->with('success', 'Treatment execution recorded. Residual risk needs its own evidenced assessment and approval.');
    }

    public function acceptance(Request $request, ClientModule $clientModule, IsmsRecord $record)
    {
        $this->nested($request, $clientModule, $record, 'risks');
        $data = $request->validate(['version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'observation_revision_id' => ['nullable', 'integer'], 'reason' => ['required', 'string', 'max:5000'], 'expires_at' => ['required', 'date_format:Y-m-d', 'after:today'], 'confirm' => ['accepted']]);
        $this->decisions->request($clientModule, $record, $request->user('client'), $data);

        return back()->with('success', 'Named risk-owner request recorded; acceptance authority must decide separately.');
    }

    public function acceptanceDecision(Request $request, ClientModule $clientModule, int $acceptance, string $action)
    {
        $this->nested($request, $clientModule);
        $data = $request->validate(['reason' => ['required', 'string', 'max:5000'], 'confirm' => ['accepted']]);
        $this->decisions->decision($clientModule, $acceptance, $request->user('client'), $data, $action);

        return back()->with('success', 'Acceptance '.$action.' decision recorded.');
    }

    public function export(Request $request, ClientModule $clientModule, string $kind)
    {
        $this->nested($request, $clientModule);
        $release = $request->query('release', 'latest');
        abort_unless(in_array($release, ['latest', 'approved'], true), 422);
        $fields = ['title' => 'Title', 'owner_name' => 'Owner'];
        foreach (RegisterFields::fields($kind) as $key => [$label,$type]) {
            $fields[$key] = $label;
        }
        foreach (RegisterFields::ratings($kind) as $prefix) {
            foreach (['likelihood', 'c', 'i', 'a'] as $key) {
                $fields[$prefix.$key] = str($prefix.$key)->replace('_', ' ')->headline()->toString();
            }
        }
        foreach (match ($kind) {
            'risks' => ['asset_ids'],'treatments' => ['parent_id', 'control_keys'],'observations' => ['parent_id', 'related_record_id'],default => []
        } as $key) {
            $fields[$key] = str($key)->replace('_', ' ')->headline()->toString();
        }

        return response()->streamDownload(function () use ($clientModule, $kind, $release, $fields) {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['ID', 'Release status', 'Revision', 'Approved by', 'Approval date', ...array_values($fields), 'Inherent score', 'Current score', 'Target estimate', 'Observed residual score', 'Band', 'Company revision', 'Activation', 'Method revision', 'Acceptance decisions'], ',', '"', '');
            IsmsRecord::where('client_module_id', $clientModule->id)->where('kind', $kind)->with('latestRevision', 'approvedRevision')->orderBy('id')->chunkById(100, function ($records) use ($out, $release, $fields, $clientModule): void {
                foreach ($records as $record) {
                    $revision = $release === 'approved' ? $record->approvedRevision : $record->latestRevision;
                    if (! $revision) {
                        continue;
                    }
                    $status = $record->approved_revision_id === $revision->id ? 'Approved release' : 'Draft / not approved';
                    try {
                        $this->guard->current($clientModule, $revision->data);
                    } catch (\Throwable) {
                        $status .= '; reassessment required';
                    }
                    $approval = DB::table('isms_decisions')->where('revision_id', $revision->id)->first();
                    $values = [];
                    foreach ($fields as $key => $label) {
                        $value = $revision->data['fields'][$key] ?? '';
                        $values[] = is_array($value) ? implode('; ', $value) : $value;
                    }
                    $scores = $revision->data['scores'];
                    $acceptances = [];
                    if ($record->kind === 'risks') {
                        foreach (DB::table('risk_acceptances')->where('risk_revision_id', $revision->id)->orderBy('id')->get() as $request) {
                            $acceptances[] = '#'.$request->id.': '.$this->decisions->status($clientModule, $request).' (expires '.$request->expires_at.')';
                        }
                    }
                    fputcsv($out, array_map([self::class, 'cell'], [$record->id, $status, $revision->number, $approval?->approved_by_name ?? '', $approval?->approved_at ?? '', ...$values, $scores['inherent'] ?? '', $scores['current'] ?? '', $scores['target'] ?? '', $scores['observed'] ?? '', $scores['band'] ?? '', $revision->data['sources']['company_revision_id'], $revision->data['sources']['activation_id'], $revision->data['method_id'] ?? '', implode('; ', $acceptances)]), ',', '"', '');
                }
            });
            fclose($out);
        }, $kind.'-'.$release.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    public static function cell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^(?:[\s\x{FEFF}]*[=+@\-]|[\t\r\n])/u', $value) ? "'".$value : $value;
    }
}
