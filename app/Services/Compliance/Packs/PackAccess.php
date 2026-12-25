<?php

namespace App\Services\Compliance\Packs;

use App\Models\AuditPack;
use App\Models\AuditPackRevision;
use App\Models\AuditPackShare;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\EvidenceItem;
use App\Models\EvidenceRevision;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Evidence\EvidenceWorkflow;
use App\Services\Compliance\Registers\RegisterGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;

class PackAccess
{
    public function __construct(private RegisterGuard $guard, private ComplianceAccess $access) {}

    public function approved(AuditPackRevision $r): void
    {
        abort_unless($r->isApproved(), 404);
        abort_unless(hash_equals($r->content_hash, $this->guard->hash($r->data)), 409, 'Frozen release integrity check failed.');
        $approval = $r->approval;
        abort_unless($approval && $approval->data['revision_hash'] === $r->content_hash && $approval->actor_id === $r->data['configuration']['authority_user_id'] && hash_equals($approval->content_hash, $this->guard->hash($approval->data)), 409, 'Release approval integrity check failed.');
    }

    public function publication(AuditPackRevision $revision): array
    {
        $approval = $revision->approval;
        $public = ['actor_id' => $approval->actor_id, 'actor_name' => $approval->actor_name, 'created_at' => $approval->created_at->utc()->toIso8601String(), 'data' => array_intersect_key($approval->data, array_flip(['revision_hash', 'authority', 'decision_basis']))];

        return [...$public, 'content_hash' => $this->guard->hash($public)];
    }

    public function eligibleShares(ClientUser $actor)
    {
        $actor = ClientUser::findOrFail($actor->id);
        abort_unless($actor->role === 'auditor' && $actor->is_active, 404);

        return AuditPackShare::where('client_id', $actor->client_id)->where('recipient_id', $actor->id)->whereNull('revoked_at')->where('expires_at', '>', now()->utc())
            ->whereHas('revision', fn ($r) => $r->whereColumn('audit_pack_revisions.pack_id', 'audit_pack_shares.pack_id')->whereColumn('audit_pack_revisions.client_id', 'audit_pack_shares.client_id')->whereColumn('audit_pack_revisions.client_module_id', 'audit_pack_shares.client_module_id')->whereColumn('audit_pack_revisions.data->configuration->authority_user_id', 'audit_pack_shares.granted_by')->whereHas('approval', fn ($a) => $a->whereColumn('actor_id', 'audit_pack_shares.granted_by')->whereColumn('data->revision_hash', 'audit_pack_revisions.content_hash'))->whereDoesntHave('decisions', fn ($d) => $d->where('action', 'withdraw')))
            ->whereHas('pack', fn ($p) => $p->whereColumn('client_id', 'audit_pack_shares.client_id')->whereColumn('client_module_id', 'audit_pack_shares.client_module_id'))
            ->whereHas('pack.programme', fn ($m) => $m->whereColumn('client_modules.id', 'audit_pack_shares.client_module_id')->where('access_status', 'granted')->whereHas('client', fn ($c) => $c->where('status', '!=', 'archived')))
            ->whereHas('grantor', fn ($g) => $g->where('is_active', true)->whereColumn('client_id', 'audit_pack_shares.client_id')->whereNotIn('role', ['viewer', 'auditor'])->where(fn ($a) => $a->where('role', 'account_owner')->orWhereExists(fn ($p) => $p->selectRaw('1')->from('client_module_members')->whereColumn('client_user_id', 'client_users.id')->whereColumn('client_module_id', 'audit_pack_shares.client_module_id')->where('role', 'approver'))));
    }

    public function read(ClientUser $actor, AuditPackShare $original, bool $log = true): AuditPackShare
    {
        $actor = ClientUser::findOrFail($actor->id);
        $share = AuditPackShare::whereKey($original->id)->with('revision.pack.programme.client')->firstOrFail();
        $module = $share->revision->pack->programme;
        abort_unless($actor->role === 'auditor' && $actor->is_active && $actor->client_id === $share->client_id && $share->recipient_id === $actor->id && ! $share->revoked_at && $share->expires_at->gt(now()->utc()), 404);
        abort_unless($module->client_id === $actor->client_id && $module->access_status === 'granted' && $module->client && ! $module->client->trashed() && $module->client->status !== 'archived' && $share->client_module_id === $module->id && $share->pack_id === $share->revision->pack_id, 404);
        $grantor = ClientUser::find($share->granted_by);
        abort_unless($grantor && $grantor->id === $share->revision->data['configuration']['authority_user_id'] && $this->access->canApprove($module, $grantor), 404);
        $this->approved($share->revision);
        abort_unless(hash_equals($share->revision_hash, $share->revision->content_hash), 409, 'Shared release hash changed.');
        if ($log) {
            $this->guard->event($module, $actor, 'audit_pack', $share->pack_id, 'shared_read', 'Read exact approved shared pack.', ['share_id' => $share->id, 'revision_id' => $share->revision_id]);
        }

        return $share;
    }

    public function attachment(ClientUser $actor, AuditPackShare $share, int $id)
    {
        // Resolve routing hints before the transaction: a consistent read before
        // a lock wait would pin an obsolete MariaDB repeatable-read snapshot.
        $hint = AuditPackShare::whereKey($share->id)->firstOrFail();

        return DB::transaction(function () use ($actor, $hint, $id) {
            $module = ClientModule::whereKey($hint->client_module_id)->lockForUpdate()->firstOrFail();
            $module->setRelation('client', $module->client()->lockForUpdate()->first());
            $actor = ClientUser::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            ClientUser::whereKey($hint->granted_by)->lockForUpdate()->firstOrFail();
            AuditPack::whereKey($hint->pack_id)->lockForUpdate()->firstOrFail();
            $share = AuditPackShare::whereKey($hint->id)->lockForUpdate()->firstOrFail();
            $share = $this->read($actor, $share, false);
            $entry = collect($share->revision->data['sections']['evidence']['items'] ?? [])->firstWhere('revision_id', $id);
            abort_unless($entry, 404);
            $r = EvidenceRevision::whereKey($id)->whereHas('item', fn ($e) => $e->where('client_id', $share->client_id)->where('client_module_id', $share->client_module_id))->with('artifact')->firstOrFail();
            EvidenceItem::whereKey($r->evidence_item_id)->where('client_id', $share->client_id)->where('client_module_id', $share->client_module_id)->lockForUpdate()->firstOrFail();
            abort_unless($r->artifact_id === $entry['artifact']['id'] && hash_equals($r->content_hash, $entry['source_hash']) && hash_equals($r->artifact->sha256, $entry['artifact']['sha256']), 409, 'Pinned evidence reference changed.');
            abort_if($r->decisions()->where('decision', 'withdraw')->exists(), 410, 'This evidence release was withdrawn. Frozen metadata is retained.');
            $artifact = $r->artifact()->lockForUpdate()->firstOrFail();
            app(EvidenceWorkflow::class)->available($artifact);
            $share = $this->read($actor, $share, false);
            abort_if($r->decisions()->where('decision', 'withdraw')->exists(), 410, 'This evidence release was withdrawn while the download waited.');
            $bytes = Storage::disk('local')->get($artifact->stored_path);
            abort_unless(hash_equals($entry['artifact']['sha256'], hash('sha256', $bytes)), 423, 'Evidence integrity check failed.');
            $share = $this->read($actor, $share, false);
            abort_if($r->decisions()->where('decision', 'withdraw')->exists(), 410, 'This evidence release was withdrawn before transfer.');
            $this->guard->event($share->pack->programme, $actor, 'audit_pack', $share->pack_id, 'shared_attachment', 'Downloaded exact authorised evidence attachment.', ['share_id' => $share->id, 'revision_id' => $share->revision_id, 'evidence_revision_id' => $id]);

            return response($bytes, 200, ['Content-Type' => 'application/octet-stream', 'Content-Disposition' => HeaderUtils::makeDisposition('attachment', 'evidence-'.$id.'.'.(in_array(strtolower(pathinfo($artifact->original_name, PATHINFO_EXTENSION)), ['pdf', 'docx', 'xlsx', 'csv', 'txt', 'png', 'jpg', 'jpeg'], true) ? strtolower(pathinfo($artifact->original_name, PATHINFO_EXTENSION)) : 'bin')), 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'"]);
        }, 3);
    }
}
