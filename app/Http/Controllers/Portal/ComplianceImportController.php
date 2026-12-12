<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveModuleActivationRequest;
use App\Models\ClientModule;
use App\Models\CompanyProfile;
use App\Models\ComplianceImport;
use App\Models\ImportSource;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Imports\ImportWorkflow;
use App\Services\Compliance\Imports\LabelledFacts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ComplianceImportController extends Controller
{
    public function __construct(private readonly ImportWorkflow $workflow) {}

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->workflow->readable($clientModule, $request->user('client'));

        return view('portal.imports.index', ['programme' => $clientModule, 'batches' => ComplianceImport::where('client_module_id', $clientModule->id)->latest('id')->paginate(15), 'policy' => DB::table('import_policies')->where('client_id', $clientModule->client_id)->first(), 'canUpload' => app(ComplianceAccess::class)->canEdit($clientModule, $request->user('client')) && $clientModule->onboarding_status !== 'in_review']);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->workflow->writable($clientModule, $request->user('client'));
        $request->validate(['request_key' => ['required', 'uuid'], 'consent' => ['accepted'], 'documents' => ['required', 'array', 'min:1', 'max:'.config('imports.max_files')], 'documents.*' => ['required', 'file', 'max:'.config('imports.max_upload_kb'), 'extensions:zip,pdf,docx,xlsx,csv,txt,png,jpg,jpeg']]);
        $batch = $this->workflow->upload($clientModule, $request->user('client'), $request->file('documents'), $request->string('request_key')->toString());

        return redirect()->route('portal.imports.show', [$clientModule, $batch])->with('success', 'Documents uploaded privately and queued for local processing.');
    }

    public function show(Request $request, ClientModule $clientModule, ComplianceImport $importBatch)
    {
        $this->nested($request, $clientModule, $importBatch);
        $profile = CompanyProfile::where('client_id', $clientModule->client_id)->first();

        return view('portal.imports.show', ['programme' => $clientModule, 'batch' => $importBatch->load('sources', 'candidates.source'), 'profile' => $profile, 'companyLabels' => LabelledFacts::COMPANY, 'contextLabels' => SaveModuleActivationRequest::FIELDS, 'canReview' => $request->user('client')->role === 'account_owner' && app(ComplianceAccess::class)->canEdit($clientModule, $request->user('client')) && $clientModule->onboarding_status !== 'in_review', 'canChange' => app(ComplianceAccess::class)->canEdit($clientModule, $request->user('client')) && ($request->user('client')->role === 'account_owner' || $importBatch->uploaded_by === $request->user('client')->id)]);
    }

    public function review(Request $request, ClientModule $clientModule, ComplianceImport $importBatch)
    {
        $this->nested($request, $clientModule, $importBatch);
        abort_unless($request->user('client')->role === 'account_owner', 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:0'], 'profile_version' => ['required', 'integer', 'min:0'], 'module_version' => ['required', 'integer', 'min:0'], 'confirm' => ['accepted'], 'decisions' => ['nullable', 'array', 'max:'.config('imports.max_candidates')], 'decisions.*' => ['array:choice,value'], 'decisions.*.choice' => ['required', 'in:accept,reject'], 'decisions.*.value' => ['nullable', 'string', 'max:10000']]);
        $this->workflow->review($importBatch, $request->user('client'), $data);

        return redirect()->route('portal.imports.show', [$clientModule, $importBatch])->with('success', 'Review confirmed. Selected values were saved into company and activation drafts. Review and approve those baselines separately.');
    }

    public function cancel(Request $request, ClientModule $clientModule, ComplianceImport $importBatch)
    {
        return $this->change($request, $clientModule, $importBatch, false);
    }

    public function retry(Request $request, ClientModule $clientModule, ComplianceImport $importBatch)
    {
        return $this->change($request, $clientModule, $importBatch, true);
    }

    private function change(Request $request, ClientModule $module, ComplianceImport $batch, bool $retry)
    {
        $this->nested($request, $module, $batch);
        $request->validate(['version' => ['required', 'integer', 'min:0']]);
        $this->workflow->changeState($batch, $request->user('client'), $request->integer('version'), $retry);

        return back()->with('success', $retry ? 'Import queued for another attempt.' : 'Import cancelled and private working files disposed of.');
    }

    public function source(Request $request, ClientModule $clientModule, ComplianceImport $importBatch, ImportSource $source)
    {
        $this->nested($request, $clientModule, $importBatch);
        abort_unless($source->import_id === $importBatch->id && $source->client_id === $clientModule->client_id, 404);
        abort_if($importBatch->raw_expires_at->isPast() || ! $source->stored_path || $importBatch->raw_disposed_at || ! in_array($source->status, ['archive', 'extracted', 'duplicate'], true) || ! in_array($source->scan_status, ['passed', 'unavailable'], true) || (config('documents.require_malware_scan') && $source->scan_status !== 'passed'), 404);
        abort_unless(Storage::disk('local')->exists($source->stored_path), 404);

        return Storage::disk('local')->download($source->stored_path, basename(str_replace('\\', '/', $source->original_name)), ['Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function nested(Request $request, ClientModule $module, ComplianceImport $batch): void
    {
        $this->workflow->readable($module, $request->user('client'));
        abort_unless($batch->client_id === $module->client_id && $batch->client_module_id === $module->id, 404);
    }
}
