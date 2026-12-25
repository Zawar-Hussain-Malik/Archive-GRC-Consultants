<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AuditPack;
use App\Models\ClientModule;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Packs\PackSources;
use App\Services\Compliance\Packs\PackWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditorPacksController extends Controller
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access, private PackWorkflow $workflow) {}

    private function read(Request $request, ClientModule $m, ?AuditPack $p = null): void
    {
        $this->guard->read($m, $request->user('client'));
        abort_unless($m->module->code === 'iso27001', 404);
        if ($p) {
            abort_unless($p->client_id === $m->client_id && $p->client_module_id === $m->id, 404);
        }
    }

    private function shared(Request $request, ClientModule $m, ?AuditPack $pack = null): array
    {
        $value = function ($key, $fallback = '') use ($request) {
            if (! is_scalar($fallback) && $fallback !== null) {
                $fallback = '';
            }$v = $request->old($key, $fallback);

            return is_scalar($v) || $v === null ? $v : $fallback;
        };
        $people = $m->client->clientUsers()->where('is_active', true);
        $lookup = function ($q, $key, $selected) use ($request, $value) {
            $term = $request->query($key, '');
            abort_unless(is_string($term) && mb_strlen($term) <= 200, 422);
            $exact = preg_match('/^#([1-9][0-9]{0,17})$/D', $term, $match) ? (int) $match[1] : null;
            $id = $value($key === 'recipient_search' ? 'recipient_id' : 'authority_user_id', $selected);
            $ids = is_scalar($id) && preg_match('/^[1-9][0-9]{0,17}$/D', (string) $id) ? [(int) $id] : [];

            return (clone $q)->when($exact, fn ($p) => $p->whereKey($exact), fn ($p) => $p->where('name', 'like', '%'.$term.'%'))->orderBy('id')->limit(100)->get()->merge((clone $q)->whereKey($ids)->get())->unique('id');
        };
        $authorities = (clone $people)->whereNotIn('role', ['viewer', 'auditor'])->where(fn ($q) => $q->where('role', 'account_owner')->orWhereIn('id', $m->members()->where('role', 'approver')->select('client_user_id')));

        return ['programme' => $m, 'pack' => $pack, 'formValue' => $value, 'sections' => PackSources::SECTIONS, 'authorities' => $lookup($authorities, 'authority_search', $pack?->latestRevision?->data['configuration']['authority_user_id'] ?? null), 'recipients' => $lookup((clone $people)->where('role', 'auditor'), 'recipient_search', null), 'canEdit' => $this->access->canEdit($m, $request->user('client')), 'canApprove' => $this->access->canApprove($m, $request->user('client'))];
    }

    public function index(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);

        return view('portal.packs.index', [...$this->shared($request, $clientModule), 'packs' => AuditPack::where('client_module_id', $clientModule->id)->where('client_id', $clientModule->client_id)->latest('id')->paginate(15)]);
    }

    public function store(Request $request, ClientModule $clientModule)
    {
        $this->read($request, $clientModule);
        $p = $this->workflow->create($clientModule, $request->user('client'), $request->all());

        return redirect()->route('portal.packs.show', [$clientModule, $p])->with('success', 'New frozen draft captured. Review the exact material and limitations before submitting.');
    }

    public function show(Request $request, ClientModule $clientModule, AuditPack $pack)
    {
        $this->read($request, $clientModule, $pack);

        return view('portal.packs.show', [...$this->shared($request, $clientModule, $pack), 'latest' => $pack->latestRevision, 'revisions' => $pack->revisions()->latest('number')->paginate(10, ['id', 'pack_id', 'number', 'actor_name', 'created_at', 'reason', 'content_hash'], 'revisions_page'), 'decisions' => $pack->decisions()->latest('id')->paginate(15, ['*'], 'decisions_page'), 'shares' => $pack->shares()->with('recipient', 'revision:id,number,content_hash')->latest('id')->paginate(15, ['*'], 'shares_page')]);
    }

    public function action(Request $request, ClientModule $clientModule, AuditPack $pack, string $action)
    {
        $this->read($request, $clientModule, $pack);
        $this->workflow->action($clientModule, $request->user('client'), $pack, $action, $request->all());

        return redirect()->route('portal.packs.show', [$clientModule, $pack])->with('success', 'Exact pack decision recorded with history.');
    }

    public function revisionAction(Request $request, ClientModule $clientModule, AuditPack $pack, int $revision, string $action)
    {
        $this->read($request, $clientModule, $pack);
        $this->workflow->action($clientModule, $request->user('client'), $pack, $action, $request->all(), $revision);

        return redirect()->route('portal.packs.show', [$clientModule, $pack])->with('success', 'Exact release sharing/withdrawal decision recorded.');
    }

    public function revoke(Request $request, ClientModule $clientModule, AuditPack $pack, int $share)
    {
        $this->read($request, $clientModule, $pack);
        $grant = $pack->shares()->whereKey($share)->firstOrFail();
        $this->workflow->action($clientModule, $request->user('client'), $pack, 'revoke', $request->all(), $grant->revision_id, $grant->id);

        return redirect()->route('portal.packs.show', [$clientModule, $pack])->with('success', 'Exact share revoked immediately.');
    }

    public function release(Request $request, ClientModule $clientModule, AuditPack $pack, int $revision)
    {
        $this->read($request, $clientModule, $pack);
        $r = $pack->revisions()->whereKey($revision)->firstOrFail();
        abort_unless(hash_equals($r->content_hash, $this->guard->hash($r->data)), 409);

        return response()->json(['snapshot' => $r->data, 'revision' => $r->only(['id', 'number', 'content_hash']), 'approval' => $r->approval, 'approved_now' => $r->isApproved()])->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="audit-pack-'.$pack->id.'-'.$r->number.'.json"');
    }

    public function snapshot(Request $request, ClientModule $clientModule, AuditPack $pack)
    {
        $this->read($request, $clientModule, $pack);
        $result = ['exported_at' => now()->utc()->toIso8601String(), 'record' => $pack->only(['id', 'title', 'status', 'version', 'approved_revision_id', 'latest_revision_id']), 'approved_release' => $pack->approvedRevision, 'approval' => $pack->approvedRevision?->approval, 'latest_release' => $pack->latestRevision];
        $queries = ['revisions' => [$pack->revisions()->select(['id', 'pack_id', 'number', 'content_hash', 'actor_name', 'reason', 'created_at']), 100], 'decisions' => [$pack->decisions(), 200], 'shares' => [$pack->shares(), 200], 'history' => [DB::table('isms_events')->where('client_id', $clientModule->client_id)->where('client_module_id', $clientModule->id)->where('subject_type', 'audit_pack')->where('subject_id', $pack->id), 500]];
        foreach ($queries as $key => [$q,$limit]) {
            $total = (clone $q)->count();
            $result[$key] = $q->latest('id')->limit($limit)->get();
            $result['coverage'][$key] = ['total' => $total, 'limit' => $limit, 'truncated' => $total > $limit, 'revision_bodies' => $key === 'revisions' ? 'Metadata only; retrieve each exact revision separately.' : null];
        }

        return response()->json($result)->header('Cache-Control', 'no-store, private')->header('Content-Disposition', 'attachment; filename="audit-pack-history-'.$pack->id.'.json"');
    }
}
