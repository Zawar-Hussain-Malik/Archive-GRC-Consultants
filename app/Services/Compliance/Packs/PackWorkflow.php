<?php

namespace App\Services\Compliance\Packs;

use App\Models\AuditPack;
use App\Models\AuditPackRevision;
use App\Models\AuditPackShare;
use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Registers\RegisterGuard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PackWorkflow
{
    public function __construct(private RegisterGuard $guard, private PackCapture $capture, private ComplianceAccess $access) {}

    public function create(ClientModule $module, ClientUser $actor, array $input): AuditPack
    {
        return DB::transaction(function () use ($module, $actor, $input) {
            [$module,$actor] = $this->guard->lock($module, $actor);
            $meta = Validator::make($input, ['request_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $c = $this->capture->configuration($input);
            $hash = $this->guard->hash($c);
            $existing = AuditPack::where('client_module_id', $module->id)->where('request_key', $meta['request_key'])->first();
            if ($existing) {
                abort_unless(hash_equals($existing->request_hash, $hash), 409, 'This creation key was used for different pack settings.');

                return $existing;
            }
            $body = $this->capture->capture($module, $c);
            $pack = AuditPack::create(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'title' => $c['title'], 'request_key' => $meta['request_key'], 'request_hash' => $hash])->fresh();
            $this->revision($module, $actor, $pack, $body, $meta['reason']);

            return $pack->fresh();
        });
    }

    private function revision(ClientModule $m, ClientUser $actor, AuditPack $pack, array $body, string $reason): void
    {
        $r = $pack->revisions()->create(['client_id' => $m->client_id, 'client_module_id' => $m->id, 'number' => $pack->revisions()->max('number') + 1, 'data' => $body, 'content_hash' => $this->guard->hash($body), 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'reason' => $reason]);
        $pack->fill(['title' => $body['configuration']['title'], 'latest_revision_id' => $r->id, 'status' => 'draft', 'version' => $pack->version + 1])->save();
        $this->guard->event($m, $actor, 'audit_pack', $pack->id, 'captured', $reason, ['revision_id' => $r->id, 'content_hash' => $r->content_hash]);
    }

    public function action(ClientModule $module, ClientUser $actor, AuditPack $original, string $action, array $input, ?int $targetRevision = null, ?int $shareId = null): void
    {
        DB::transaction(function () use ($module, $actor, $original, $action, $input, $targetRevision, $shareId) {
            [$module,$actor] = $this->guard->lock($module, $actor, in_array($action, ['capture', 'submit'], true) ? 'edit' : 'approve');
            $pack = AuditPack::whereKey($original->id)->where('client_id', $module->client_id)->where('client_module_id', $module->id)->lockForUpdate()->firstOrFail();
            $meta = Validator::make($input, ['pack_id' => ['required', 'integer'], 'version' => ['required', 'integer'], 'revision_id' => ['required', 'integer'], 'content_hash' => ['required', 'string', 'size:64'], 'confirm' => ['accepted'], 'reason' => ['required', 'string', 'max:2000']])->validate();
            $r = $pack->revisions()->whereKey($targetRevision ?? $pack->latest_revision_id)->firstOrFail();
            abort_unless($pack->id === (int) $meta['pack_id'] && $pack->version === (int) $meta['version'] && $r->id === (int) $meta['revision_id'] && hash_equals($r->content_hash, $meta['content_hash']) && hash_equals($r->content_hash, $this->guard->hash($r->data)), 409, 'Pack, release or content changed. Reload this exact release.');
            $extra = [];
            if ($action === 'capture') {
                abort_if($pack->status === 'in_review', 409, 'Return pending content before recapturing.');
                $body = $this->capture->capture($module, $input);
                $this->revision($module, $actor, $pack, $body, $meta['reason']);

                return;
            }
            if (in_array($action, ['submit', 'approve'], true)) {
                abort_unless($pack->status === ($action === 'submit' ? 'draft' : 'in_review') && $pack->latest_revision_id === $r->id, 409);
                $current = $this->capture->capture($module, $r->data['configuration'], $r->data['captured_at']);
                abort_unless(hash_equals($r->content_hash, $this->guard->hash($current)), 409, 'Selected sources, records or availability changed. Explicitly capture a new release and review it.');
                if ($action === 'approve') {
                    $this->authority($module, $actor, $r);
                    Validator::make($input, ['confirm_authority' => ['accepted'], 'confirm_limitations' => ['accepted'], 'decision_basis' => ['required', 'string', 'max:5000']])->validate();
                    $pack->approved_revision_id = $r->id;
                    $pack->status = 'approved';
                    $extra['decision_basis'] = $input['decision_basis'];
                } else {
                    $pack->status = 'in_review';
                }
            } elseif ($action === 'return') {
                abort_unless($pack->status === 'in_review' && $pack->latest_revision_id === $r->id, 409);
                $pack->status = 'draft';
            } elseif ($action === 'withdraw') {
                abort_unless($r->isApproved(), 409, 'This release is not an operative approved release.');
                if ($pack->approved_revision_id === $r->id) {
                    $pack->approved_revision_id = null;
                }
                if ($pack->latest_revision_id === $r->id) {
                    $pack->status = 'withdrawn';
                }
            } elseif ($action === 'share') {
                abort_unless($r->isApproved(), 409, 'Approve the exact release before sharing it.');
                $this->authority($module, $actor, $r);
                $grant = Validator::make($input, ['recipient_id' => ['required', 'integer', 'min:1'], 'expires_at' => ['required', 'date_format:Y-m-d\TH:i'], 'confirm_share' => ['accepted']])->validate();
                $recipient = ClientUser::whereKey($grant['recipient_id'])->where('client_id', $module->client_id)->where('role', 'auditor')->where('is_active', true)->lockForUpdate()->first();
                if (! $recipient) {
                    throw ValidationException::withMessages(['recipient_id' => 'Select an active auditor-only account in this organisation.']);
                }
                $expiry = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $grant['expires_at'], 'UTC');
                if ($expiry->lte(now()->utc()) || $expiry->gt(now()->utc()->addDays(366))) {
                    throw ValidationException::withMessages(['expires_at' => 'Choose an explicit future UTC expiry within366days.']);
                }
                $share = AuditPackShare::create(['pack_id' => $pack->id, 'revision_id' => $r->id, 'client_id' => $module->client_id, 'client_module_id' => $module->id, 'recipient_id' => $recipient->id, 'granted_by' => $actor->id, 'granted_by_name' => $actor->name, 'reason' => $meta['reason'], 'revision_hash' => $r->content_hash, 'expires_at' => $expiry])->fresh();
                $extra = ['share_id' => $share->id, 'recipient_id' => $recipient->id, 'expires_at' => $expiry->toIso8601String()];
            } elseif ($action === 'revoke') {
                $share = $pack->shares()->whereKey($shareId)->where('revision_id', $r->id)->lockForUpdate()->firstOrFail();
                $v = Validator::make($input, ['share_version' => ['required', 'integer']])->validate();
                abort_unless(! $share->revoked_at && $share->version === (int) $v['share_version'], 409, 'Share changed; reload its exact state.');
                $share->update(['revoked_at' => now()->utc(), 'version' => $share->version + 1]);
                $extra = ['share_id' => $share->id, 'recipient_id' => $share->recipient_id];
            } else {
                abort(404);
            }
            $pack->version++;
            $pack->save();
            $data = ['revision_hash' => $r->content_hash, 'reason' => $meta['reason'], 'authority' => $r->data['release_authority'], 'status' => $pack->status, ...$extra];
            $pack->decisions()->create(['revision_id' => $r->id, 'client_id' => $module->client_id, 'client_module_id' => $module->id, 'action' => $action, 'data' => $data, 'content_hash' => $this->guard->hash($data), 'actor_id' => $actor->id, 'actor_name' => $actor->name]);
            $this->guard->event($module, $actor, 'audit_pack', $pack->id, $action, $meta['reason'], ['revision_id' => $r->id, 'content_hash' => $r->content_hash, ...$extra]);
        });
    }

    private function authority(ClientModule $m, ClientUser $actor, AuditPackRevision $r): void
    {
        $authority = $this->guard->user($m, $r->data['configuration']['authority_user_id']);
        abort_unless($this->access->canApprove($m, $authority) && $actor->id === $authority->id, 403, 'Only the named release authority may approve or share this exact material.');
    }
}
