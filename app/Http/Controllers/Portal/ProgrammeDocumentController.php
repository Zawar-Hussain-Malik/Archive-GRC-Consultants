<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateProgrammeDocumentsRequest;
use App\Models\ClientModule;
use App\Models\CompanyProfile;
use App\Models\ProgrammeDocument;
use App\Models\ProgrammeDocumentRevision;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Documents\DocumentWorkflow;
use App\Services\Compliance\Documents\OriginalTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProgrammeDocumentController extends Controller
{
    public function __construct(private readonly DocumentWorkflow $workflow, private readonly ComplianceAccess $access) {}

    public function index(Request $request, ClientModule $clientModule)
    {
        $actor = $request->user('client');
        $this->workflow->readable($clientModule, $actor);
        $documents = ProgrammeDocument::with('latestRevision', 'approvedRevision')->where('client_module_id', $clientModule->id)->get();

        return view('portal.documents.index', ['programme' => $clientModule, 'documents' => $documents, 'templates' => OriginalTemplates::TITLES, 'profile' => CompanyProfile::with('currentRevision')->where('client_id', $clientModule->client_id)->first(), 'activation' => $clientModule->currentActivation, 'canEdit' => $this->access->canEdit($clientModule, $actor), 'workflow' => $this->workflow]);
    }

    public function generate(GenerateProgrammeDocumentsRequest $request, ClientModule $clientModule)
    {
        $this->workflow->generate($clientModule, $request->user('client'), $request->validated());

        return redirect()->route('portal.controlled-documents.index', $clientModule)->with('success', 'Generation completed from approved inputs. Review the drafts before submitting them.');
    }

    public function show(Request $request, ClientModule $clientModule, ProgrammeDocument $document, ?ProgrammeDocumentRevision $revision = null)
    {
        $this->nested($request, $clientModule, $document, $revision);
        $document->load('latestRevision.approval', 'approvedRevision.approval');
        $history = $document->revisions()->select(['id', 'document_id', 'number', 'created_by_name', 'created_at'])->with('approval')->paginate(15, ['*'], 'revisions_page');
        $revision ??= $document->latestRevision;

        return view('portal.documents.show', ['programme' => $clientModule, 'document' => $document, 'revision' => $revision, 'canEdit' => $this->access->canEdit($clientModule, $request->user('client')), 'canApprove' => $this->access->canApprove($clientModule, $request->user('client')), 'stale' => $this->workflow->stale($clientModule, $revision), 'history' => $history, 'events' => DB::table('programme_document_events')->where('document_id', $document->id)->latest('id')->paginate(20, ['*'], 'events_page')]);
    }

    public function update(Request $request, ClientModule $clientModule, ProgrammeDocument $document)
    {
        $this->nested($request, $clientModule, $document);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1'], 'body' => ['required', 'string', 'max:'.DocumentWorkflow::MAX_BODY], 'review_months' => ['sometimes', 'integer', 'min:1', 'max:36'], 'change_summary' => ['required', 'string', 'max:2000']]);
        $this->workflow->save($document, $request->user('client'), $data);

        return $this->back($clientModule, $document, 'New draft revision saved; approved releases are preserved.');
    }

    public function submit(Request $request, ClientModule $clientModule, ProgrammeDocument $document)
    {
        return $this->decision($request, $clientModule, $document, 'submitted');
    }

    public function approve(Request $request, ClientModule $clientModule, ProgrammeDocument $document)
    {
        return $this->decision($request, $clientModule, $document, 'approved');
    }

    public function return(Request $request, ClientModule $clientModule, ProgrammeDocument $document)
    {
        return $this->decision($request, $clientModule, $document, 'returned');
    }

    public function review(Request $request, ClientModule $clientModule, ProgrammeDocument $document)
    {
        return $this->decision($request, $clientModule, $document, 'reviewed_without_change');
    }

    private function decision(Request $request, ClientModule $module, ProgrammeDocument $document, string $action)
    {
        $this->nested($request, $module, $document);
        $rules = ['version' => ['required', 'integer', 'min:1'], 'revision_id' => ['required', 'integer', 'min:1'], 'content_hash' => ['required', 'string', 'size:64']];
        if ($action !== 'returned') {
            $rules['confirm'] = ['accepted'];
        }
        if (in_array($action, ['returned', 'reviewed_without_change'], true)) {
            $rules['reason'] = ['required', 'string', 'max:2000'];
        }
        if ($action === 'approved') {
            $rules['confirm_authority'] = ['accepted'];
            if ($document->template_code === 'risk_methodology') {
                $rules['confirm_criteria'] = ['accepted'];
            }
        }
        $this->workflow->decide($document, $request->user('client'), $request->validate($rules), $action);

        return $this->back($module, $document, match ($action) {
            'approved' => 'Exact revision approved. Implementation and individual risk acceptance remain separate.','submitted' => 'Saved revision submitted for client approval.','returned' => 'Submitted revision returned for changes.',default => 'Review recorded without a new content revision.'
        });
    }

    public function download(Request $request, ClientModule $clientModule, ProgrammeDocument $document, ProgrammeDocumentRevision $revision)
    {
        $this->nested($request, $clientModule, $document, $revision);
        $revision->load('approval');
        $format = $request->query('format', 'txt');
        abort_unless(in_array($format, ['txt', 'html'], true), 422);
        $status = $revision->approval ? ($document->approved_revision_id === $revision->id ? 'APPROVED' : 'SUPERSEDED APPROVED') : 'DRAFT / NOT APPROVED';
        $sourceStale = $this->workflow->stale($clientModule, $revision);
        $metadata = $status.($sourceStale ? ' — SOURCE/TEMPLATE REASSESSMENT REQUIRED' : '')."\n".$document->title.' — revision '.$revision->number."\nSHA-256: ".$revision->content_hash."\nCompany revision ID: ".$revision->company_revision_id.'; activation ID: '.$revision->activation_id."\nAuthoritative review interval: ".$revision->settings['review_months']." months\nTemplate: ".$revision->template_code.' / '.$revision->template_release."\n".($revision->approval ? 'Approved by '.$revision->approval->approved_by_name.' on '.$revision->approval->approved_at->toIso8601String() : 'Not approved')."\n\n";
        $body = $format === 'html' ? view('portal.documents.export', ['document' => $document, 'revision' => $revision, 'metadata' => $metadata])->render() : $metadata.$revision->body;

        return response()->streamDownload(fn () => print ($body), $document->template_code.'-r'.$revision->number.'.'.$format, ['Content-Type' => $format === 'html' ? 'text/html; charset=UTF-8' : 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function nested(Request $request, ClientModule $module, ProgrammeDocument $document, ?ProgrammeDocumentRevision $revision = null): void
    {
        $this->workflow->readable($module, $request->user('client'));
        abort_unless($document->client_id === $module->client_id && $document->client_module_id === $module->id, 404);
        if ($revision) {
            abort_unless($revision->document_id === $document->id && $revision->client_id === $module->client_id, 404);
        }
    }

    private function back(ClientModule $module, ProgrammeDocument $document, string $message)
    {
        return redirect()->route('portal.controlled-documents.show', [$module, $document])->with('success', $message);
    }
}
