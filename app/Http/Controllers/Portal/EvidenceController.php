<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\EvidenceItem;
use App\Models\EvidenceRevision;
use App\Models\IsmsRecord;
use App\Models\SoaEntry;
use App\Models\SoaWorkspace;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;

class EvidenceController extends Controller
{
    public function __construct(private RegisterGuard $guard, private EvidenceWorkflow $workflow, private ComplianceAccess $access) {}

    private function read(Request $request, ClientModule $module, ?EvidenceItem $item = null): void
    {
        $this->guard->read($module, $request->user('client'));
        abort_unless($module->module->code === 'iso27001', 404);
        if ($item) {
            abort_unless($item->client_module_id === $module->id && $item->client_id === $module->client_id, 404);
        }
    }

    private function shared(Request $request, ClientModule $module, ?EvidenceItem $item = null): array
    {
        $term = $request->query('reference_search', '');
        abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
        $sources = null;
        try {
            $sources = $this->guard->sources($module);
        } catch (\Throwable) {
        }
        $links = $item?->latestRevision?->links ?? collect();
        $recordQuery = IsmsRecord::where('client_module_id', $module->id)->whereIn('kind', ['risks', 'treatments'])->whereNotNull('approved_revision_id')->with('approvedRevision');
        $records = (clone $recordQuery)->when($term !== '', fn ($q) => $q->whereHas('approvedRevision', fn ($r) => $r->where('data->fields->title', 'like', '%'.$term.'%')))->limit(100)->get();
        $records = $records->merge((clone $recordQuery)->whereIn('id', $links->pluck('record_id')->filter())->limit(100)->get())->unique('id');
        $controlQuery = SoaEntry::where('workspace_id', SoaWorkspace::where('client_module_id', $module->id)->value('id'));
        $controls = (clone $controlQuery)->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('control_key', 'like', '%'.$term.'%')->orWhere('description', 'like', '%'.$term.'%')))->limit(100)->get();
        $controls = $controls->merge((clone $controlQuery)->whereIn('id', $links->pluck('entry_id')->filter())->limit(100)->get())->unique('id');
        $ownerTerm = $request->query('owner_search', '');
        abort_unless(is_string($ownerTerm) && mb_strlen($ownerTerm) <= 200, 422);
        $ownerId = $item?->latestRevision?->data['owner_user_id'];
        $ownerQuery = $module->client->clientUsers()->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor']);
        $users = (clone $ownerQuery)->where('name', 'like', '%'.$ownerTerm.'%')->orderBy('id')->limit(100)->get();
        if ($ownerId) {
            $users = $users->merge((clone $ownerQuery)->whereKey($ownerId)->get())->unique('id');
        }

        return ['programme' => $module, 'sources' => $sources, 'records' => $records, 'controls' => $controls, 'users' => $users, 'policy' => DB::table('evidence_policies')->where('client_id', $module->client_id)->first(), 'canEdit' => $this->access->canEdit($module, $request->user('client')), 'canApprove' => $this->access->canApprove($module, $request->user('client')), 'workflow' => $this->workflow];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);

        return view('portal.evidence.index', [...$this->shared($request, $clientModule), 'item' => null, 'items' => EvidenceItem::where('client_module_id', $clientModule->id)->with('latestRevision', 'approvedRevision.artifact')->latest('id')->paginate(20)]);
    }

    public function show(Request $request, ClientModule $clientModule, EvidenceItem $evidence)
    {
        $this->read($request, $clientModule, $evidence);
        $evidence->load('latestRevision.artifact', 'latestRevision.links', 'approvedRevision.artifact');

        return view('portal.evidence.show', [...$this->shared($request, $clientModule, $evidence), 'item' => $evidence, 'history' => $evidence->revisions()->with('artifact', 'links', 'decisions')->paginate(10, ['*'], 'history_page'), 'events' => DB::table('isms_events')->where('client_module_id', $clientModule->id)->where('subject_type', 'evidence')->where('subject_id', $evidence->id)->latest('id')->paginate(15, ['*'], 'events_page')]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $item = $this->workflow->save($clientModule, $request->user('client'), $this->input($request));

        return redirect()->route('portal.evidence.show', [$clientModule, $item])->with('success', 'Evidence saved privately. Review the file, scope, period and links before submitting.');
    }

    public function update(Request $request, ClientModule $clientModule, EvidenceItem $evidence)
    {
        $this->read($request, $clientModule, $evidence);
        $this->workflow->save($clientModule, $request->user('client'), $this->input($request), $evidence);

        return redirect()->route('portal.evidence.show', [$clientModule, $evidence])->with('success', 'New evidence revision saved; earlier approved releases are preserved.');
    }

    private function input(Request $request): array
    {
        $input = $request->all();
        if ($request->boolean('link_form')) {
            $data = $request->validate(['record_ids' => ['nullable', 'array', 'max:100'], 'record_ids.*' => ['integer', 'distinct'], 'control_ids' => ['nullable', 'array', 'max:100'], 'control_ids.*' => ['integer', 'distinct'], 'record_versions' => ['nullable', 'array', 'max:200'], 'record_versions.*' => ['integer'], 'control_versions' => ['nullable', 'array', 'max:200'], 'control_versions.*' => ['integer'], 'control_hashes' => ['nullable', 'array', 'max:200'], 'control_hashes.*' => ['string', 'size:64']]);
            $input['record_links'] = array_map(fn ($id) => ['record_id' => $id, 'revision_id' => $data['record_versions'][$id] ?? 0], $data['record_ids'] ?? []);
            $input['control_links'] = array_map(fn ($id) => ['entry_id' => $id, 'version' => $data['control_versions'][$id] ?? -1, 'content_hash' => $data['control_hashes'][$id] ?? ''], $data['control_ids'] ?? []);
        }

        return $input;
    }

    public function decide(Request $request, ClientModule $clientModule, EvidenceItem $evidence, string $action)
    {
        $this->read($request, $clientModule, $evidence);
        $this->workflow->decide($clientModule, $request->user('client'), $evidence, $action, $request->all());

        return redirect()->route('portal.evidence.show', [$clientModule, $evidence])->with('success', 'Named evidence decision recorded: '.$action.'.');
    }

    public function download(Request $request, ClientModule $clientModule, EvidenceItem $evidence, EvidenceRevision $revision)
    {
        $this->read($request, $clientModule, $evidence);
        abort_unless($revision->evidence_item_id === $evidence->id, 404);

        return DB::transaction(function () use ($request, $clientModule, $evidence, $revision) {
            $module = ClientModule::whereKey($clientModule->id)->lockForUpdate()->firstOrFail();
            $actor = ClientUser::whereKey($request->user('client')->id)->lockForUpdate()->firstOrFail();
            $module->setRelation('client', $module->client()->lockForUpdate()->first());
            $this->guard->read($module, $actor);
            EvidenceItem::whereKey($evidence->id)->lockForUpdate()->firstOrFail();
            $artifact = $revision->artifact()->lockForUpdate()->firstOrFail();
            $this->workflow->available($artifact);
            $bytes = Storage::disk('local')->get($artifact->stored_path);
            abort_unless(hash_equals($artifact->sha256, hash('sha256', $bytes)), 423, 'Evidence integrity check failed.');
            $this->guard->event($module, $actor, 'evidence', $evidence->id, 'download', 'Exact private artifact downloaded.', ['revision_id' => $revision->id, 'artifact_id' => $artifact->id]);
            $response = response($bytes, 200, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'"]);
            $extension = strtolower(pathinfo($artifact->original_name, PATHINFO_EXTENSION));
            $safeExtension = in_array($extension, ['pdf', 'docx', 'xlsx', 'csv', 'txt', 'png', 'jpg', 'jpeg'], true) ? $extension : 'bin';
            $fallback = 'evidence-'.$artifact->id.'.'.$safeExtension;
            $filename = $safeExtension === 'bin' ? $fallback : (preg_replace('/[\p{Cc}\p{Cf}]/u', '_', $artifact->original_name) ?? $fallback);
            $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition('attachment', $filename, $fallback));

            return $response;
        });
    }
}
