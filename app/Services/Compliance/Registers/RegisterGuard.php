<?php

namespace App\Services\Compliance\Registers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\IsmsRecord;
use App\Models\ProgrammeDocument;
use App\Models\RiskMethod;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\ComplianceAudit;
use App\Services\Compliance\Documents\DocumentWorkflow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterGuard
{
    public function __construct(private ComplianceAccess $access, private ComplianceAudit $audit) {}

    public function read(ClientModule $module, ClientUser $actor): void
    {
        abort_unless($this->access->canRead($module, $actor), 404);
    }

    public function lock(ClientModule $module, ClientUser $actor, string $mode = 'edit'): array
    {
        $module = ClientModule::whereKey($module->id)->lockForUpdate()->firstOrFail();
        $actor = ClientUser::whereKey($actor->id)->lockForUpdate()->firstOrFail();
        $module->setRelation('client', $module->client()->lockForUpdate()->first());
        $this->read($module, $actor);
        $allowed = match ($mode) {
            'approve' => $this->access->canApprove($module, $actor),'decision' => $module->access_status === 'granted' && $module->client->status !== 'archived' && $actor->role !== 'viewer',default => $this->access->canEdit($module, $actor)
        };
        abort_unless($allowed, 403);
        abort_unless($module->module->code === 'iso27001', 422);

        return [$module, $actor];
    }

    public function user(ClientModule $module, int $id): ClientUser
    {
        $user = ClientUser::whereKey($id)->where('client_id', $module->client_id)->where('is_active', true)->whereNotIn('role', ['viewer', 'auditor'])->first();
        if (! $user) {
            throw ValidationException::withMessages(['owner_user_id' => 'Select an active non-viewer in this organisation.']);
        }

        return $user;
    }

    public function sources(ClientModule $module): array
    {
        [$profile,$activation] = app(DocumentWorkflow::class)->sources($module);

        return ['company_revision_id' => $profile->id, 'activation_id' => $activation->id];
    }

    public function method(ClientModule $module): RiskMethod
    {
        $method = RiskMethod::where('client_module_id', $module->id)->latest('number')->first();
        if (! $method) {
            throw ValidationException::withMessages(['method_id' => 'Approve operational criteria against an approved risk methodology first.']);
        }
        $doc = ProgrammeDocument::where('client_module_id', $module->id)->where('template_code', 'risk_methodology')->first();
        abort_unless($doc && $doc->approved_revision_id === $method->document_revision_id && $doc->approvedRevision?->approval && hash_equals($method->document_hash, $doc->approvedRevision->content_hash) && ! app(DocumentWorkflow::class)->stale($module, $doc->approvedRevision), 409, 'The approved risk methodology changed. Confirm current operational criteria and reassess dependent records.');
        $this->user($module, $method->acceptance_authority_user_id);

        return $method;
    }

    public function approved(ClientModule $module, int $id, string $kind): IsmsRecord
    {
        $record = IsmsRecord::whereKey($id)->where('client_module_id', $module->id)->where('kind', $kind)->with('approvedRevision')->first();
        if (! $record?->approvedRevision) {
            throw ValidationException::withMessages(['references' => 'Choose an approved '.$kind.' record from this programme.']);
        }
        $this->current($module, $record->approvedRevision->data);

        return $record;
    }

    public function current(ClientModule $module, array $data): void
    {
        abort_unless($data['sources'] === $this->sources($module), 409, 'Company or activation source changed; rebase and review this record.');
        if (! empty($data['method_id'])) {
            abort_unless($this->method($module)->id === $data['method_id'], 409, 'Operational risk criteria changed; reassess this record.');
        }
        $this->user($module, (int) $data['fields']['owner_user_id']);
        foreach ($data['dependencies'] ?? [] as $dependency) {
            $target = IsmsRecord::whereKey($dependency['record_id'])->where('client_module_id', $module->id)->with('approvedRevision')->first();
            abort_unless($target && $target->approved_revision_id === $dependency['revision_id'] && hash_equals($target->approvedRevision->content_hash, $dependency['hash']), 409, 'A linked approved record changed. Rebase this record before approval.');
            $this->current($module, $target->approvedRevision->data);
        }
        if (! empty($data['fields']['execution_update_id'])) {
            $latest = DB::table('treatment_updates')->where('record_id', $data['fields']['related_record_id'])->latest('id')->first();
            abort_unless($latest && $latest->id === $data['fields']['execution_update_id'] && $latest->execution_state === 'implemented', 409, 'Treatment execution evidence changed. Reassess this observation.');
        }
    }

    public function expected(ClientModule $module, int $id, string $kind, array $expected): IsmsRecord
    {
        $record = $this->approved($module, $id, $kind);
        abort_unless(isset($expected[$id]) && $record->approved_revision_id === (int) $expected[$id], 409, 'A linked approved revision changed after this form opened. Reload and review the current release.');

        return $record;
    }

    public function dependency(IsmsRecord $record, string $relation): array
    {
        return ['record_id' => $record->id, 'revision_id' => $record->approved_revision_id, 'hash' => $record->approvedRevision->content_hash, 'relation' => $relation];
    }

    public function event(ClientModule $module, ClientUser $actor, string $type, int $id, string $action, string $reason, array $metadata = []): void
    {
        DB::table('isms_events')->insert(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'subject_type' => $type, 'subject_id' => $id, 'action' => $action, 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'reason' => $reason, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        $this->audit->record($module->client_id, $module->id, $actor, 'register_'.$action, ['type' => $type, 'id' => $id, 'revision_id' => $metadata['revision_id'] ?? null]);
    }

    public function hash(array $data): string
    {
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function score(array $fields, string $prefix): int
    {
        return (int) $fields[$prefix.'likelihood'] * max((int) $fields[$prefix.'c'], (int) $fields[$prefix.'i'], (int) $fields[$prefix.'a']);
    }

    public function band(RiskMethod $method, int $score): string
    {
        return $score <= $method->low_max ? 'Low' : ($score <= $method->medium_max ? 'Medium' : 'High');
    }
}
