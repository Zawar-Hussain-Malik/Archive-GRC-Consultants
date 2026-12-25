<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\IsmsRecord;
use App\Models\ProgrammeDocument;
use App\Models\SoaEntry;
use App\Models\SoaRevision;
use App\Models\SoaWorkspace;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Registers\SoaWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SoaController extends Controller
{
    public function __construct(private RegisterGuard $guard, private SoaWorkflow $workflow, private ComplianceAccess $access) {}

    private function workspace(Request $request, ClientModule $module): SoaWorkspace
    {
        $this->guard->read($module, $request->user('client'));

        return SoaWorkspace::where('client_module_id', $module->id)->firstOrFail();
    }

    public function initialize(Request $request, ClientModule $clientModule)
    {
        $this->workflow->initialize($clientModule, $request->user('client'));

        return redirect()->route('portal.soa.index', $clientModule)->with('success', '93 reference decisions prepared as undecided.');
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->guard->read($clientModule, $request->user('client'));
        $workspace = SoaWorkspace::where('client_module_id', $clientModule->id)->with('latestRevision', 'approvedRevision')->first();
        $query = $workspace?->entries();
        if ($query && in_array($request->query('applicability'), ['undecided', 'include', 'exclude'], true)) {
            $query->where('applicability', $request->query('applicability'));
        }

        $entries = $query?->paginate(20);
        $reviews = $entries ? DB::table('soa_entry_reviews')->join('soa_entries', 'soa_entries.id', '=', 'soa_entry_reviews.entry_id')->whereColumn('soa_entries.version', 'soa_entry_reviews.entry_version')->whereColumn('soa_entries.content_hash', 'soa_entry_reviews.content_hash')->whereIn('soa_entry_reviews.entry_id', $entries->pluck('id'))->select('soa_entry_reviews.*')->get()->keyBy('entry_id') : collect();
        $snapshotCurrent = ! $workspace?->approvedRevision || $this->workflow->snapshotCurrent($clientModule, $workspace->approvedRevision->data);

        return view('portal.soa.index', ['programme' => $clientModule, 'workspace' => $workspace, 'entries' => $entries, 'reviews' => $reviews, 'snapshotCurrent' => $snapshotCurrent, 'canEdit' => $this->access->canEdit($clientModule, $request->user('client')), 'canApprove' => $this->access->canApprove($clientModule, $request->user('client')), 'history' => $workspace ? SoaRevision::where('workspace_id', $workspace->id)->select(['id', 'workspace_id', 'number', 'created_by_name', 'created_at'])->latest('number')->paginate(10, ['*'], 'history_page') : null]);
    }

    public function entry(Request $request, ClientModule $clientModule, SoaEntry $entry)
    {
        $workspace = $this->workspace($request, $clientModule);
        abort_unless($entry->workspace_id === $workspace->id, 404);
        $sources = null;
        try {
            $sources = $this->guard->sources($clientModule);
        } catch (\Throwable) {
        }

        $term = $request->query('reference_search', '');
        $ownerTerm = $request->query('owner_search', '');
        abort_unless(is_string($term) && is_string($ownerTerm) && mb_strlen($term) <= 200 && mb_strlen($ownerTerm) <= 200, 422);
        $riskQuery = IsmsRecord::where('client_module_id', $clientModule->id)->where('kind', 'risks')->whereNotNull('approved_revision_id')->with('approvedRevision');
        $riskChoices = (clone $riskQuery)->when($term !== '', fn ($q) => $q->whereHas('approvedRevision', fn ($revision) => $revision->where('data->fields->title', 'like', '%'.$term.'%')))->limit(100)->get();
        $retained = array_column($entry->links['risks'] ?? [], 'record_id');
        if ($retained) {
            $riskChoices = $riskChoices->merge((clone $riskQuery)->whereIn('id', $retained)->limit(100)->get())->unique('id')->values();
        }

        return view('portal.soa.entry', ['programme' => $clientModule, 'workspace' => $workspace, 'entry' => $entry, 'sources' => $sources, 'canEdit' => $this->access->canEdit($clientModule, $request->user('client')), 'canApprove' => $this->access->canApprove($clientModule, $request->user('client')), 'users' => $clientModule->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor'])->when($ownerTerm !== '', fn ($q) => $q->where('name', 'like', '%'.$ownerTerm.'%'))->limit(100)->get(), 'risks' => $riskChoices, 'documents' => ProgrammeDocument::where('client_module_id', $clientModule->id)->whereNotNull('approved_revision_id')->get(), 'reviews' => DB::table('soa_entry_reviews')->where('entry_id', $entry->id)->latest('id')->paginate(10), 'events' => DB::table('isms_events')->where('subject_type', 'soa_entry')->where('subject_id', $entry->id)->where('client_module_id', $clientModule->id)->latest('id')->limit(20)->get()]);
    }

    public function save(Request $request, ClientModule $clientModule, SoaEntry $entry)
    {
        $workspace = $this->workspace($request, $clientModule);
        abort_unless($entry->workspace_id === $workspace->id, 404);
        $this->workflow->save($workspace, $entry, $request->user('client'), $request->all());

        return back()->with('success', 'Proposed control decision saved. Named client confirmation is required.');
    }

    public function confirm(Request $request, ClientModule $clientModule, SoaEntry $entry)
    {
        $workspace = $this->workspace($request, $clientModule);
        abort_unless($entry->workspace_id === $workspace->id, 404);
        $data = $request->validate(['version' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted']]);
        $this->workflow->confirm($workspace, $entry, $request->user('client'), (int) $data['version'], $data['content_hash']);

        return back()->with('success', 'Named client inclusion/exclusion confirmation recorded. Implementation remains a separate declared state.');
    }

    public function custom(Request $request, ClientModule $clientModule)
    {
        $workspace = $this->workspace($request, $clientModule);
        $data = $request->validate(['description' => ['required', 'string', 'max:2000'], 'change_reason' => ['required', 'string', 'max:2000'], 'version' => ['required', 'integer']]);
        $entry = $this->workflow->custom($workspace, $request->user('client'), $data);

        return redirect()->route('portal.soa.entry', [$clientModule, $entry]);
    }

    public function decide(Request $request, ClientModule $clientModule, string $action)
    {
        $workspace = $this->workspace($request, $clientModule);
        $rules = ['version' => ['required', 'integer']];
        if ($action === 'return') {
            $rules['reason'] = ['required', 'string', 'max:2000'];
        } else {
            $rules['confirm'] = ['accepted'];
        } if ($action === 'approve') {
            $rules['revision_id'] = ['required', 'integer'];
            $rules['content_hash'] = ['required', 'string', 'size:64'];
            $rules['confirm_management_scope'] = ['accepted'];
        }
        $this->workflow->decide($workspace, $request->user('client'), $request->validate($rules), $action);

        return back()->with('success', 'Exact SoA '.$action.' recorded.');
    }

    public function export(Request $request, ClientModule $clientModule, SoaRevision $revision)
    {
        $workspace = $this->workspace($request, $clientModule);
        abort_unless($revision->workspace_id === $workspace->id, 404);
        $approval = DB::table('soa_approvals')->where('revision_id', $revision->id)->first();
        $status = $approval ? ($workspace->approved_revision_id === $revision->id ? 'APPROVED' : 'SUPERSEDED APPROVED') : 'SUBMITTED / NOT APPROVED';
        if (! $this->workflow->snapshotCurrent($clientModule, $revision->data)) {
            $status .= '; reassessment required';
        }

        return response()->streamDownload(function () use ($revision, $status, $approval) {
            $out = fopen('php://output', 'wb');
            fputcsv($out, ['SoA status', 'Revision', 'Approver', 'SoA approved at', 'Control reference', 'Prompt', 'Applicability', 'Justification', 'Basis', 'Scope', 'Owner ID', 'Declared implementation', 'Implementation description', 'Evidence requirements', 'Evidence', 'Evidence date', 'Evidence review due', 'Reviewer', 'Decision reviewed at', 'Sources', 'SHA-256'], ',', '"', '');
            foreach ($revision->data['entries'] as $entry) {
                fputcsv($out, array_map([OperatingRegistersController::class, 'cell'], [$status, $revision->number, $approval?->approved_by_name ?? '', $approval?->created_at ?? '', $entry['control_key'], $entry['description'], $entry['applicability'], $entry['justification'], $entry['basis'], $entry['scope'], $entry['owner_user_id'] ?? '', $entry['implementation_state'], $entry['implementation_description'] ?? '', $entry['evidence_requirements'] ?? '', $entry['evidence_reference'] ?? '', $entry['evidence_date'] ?? '', $entry['evidence_review_due'] ?? '', $entry['reviewer'], $entry['reviewed_at'] ?? '', json_encode(['scope_sources' => $revision->data['sources'], 'links' => $entry['links']]), $revision->content_hash]), ',', '"', '');
            } fclose($out);
        }, 'soa-r'.$revision->number.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }
}
