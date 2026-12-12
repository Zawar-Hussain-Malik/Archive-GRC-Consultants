<?php

namespace App\Services\Compliance\Registers;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\IsmsRecord;
use App\Services\Compliance\ComplianceAccess;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RiskDecisions
{
    public function __construct(private RegisterGuard $guard, private RecordWorkflow $records) {}

    public function progress(ClientModule $module, IsmsRecord $plan, ClientUser $actor, array $input): void
    {
        DB::transaction(function () use ($module, $plan, $actor, $input): void {
            [$module,$actor] = $this->guard->lock($module, $actor, 'decision');
            $plan = IsmsRecord::whereKey($plan->id)->where('client_module_id', $module->id)->where('kind', 'treatments')->lockForUpdate()->firstOrFail();
            $this->records->exact($plan, $input);
            abort_unless($plan->status === 'approved' && $plan->latest_revision_id === $plan->approved_revision_id, 409, 'Complete approval of the current plan before recording implementation.');
            $this->guard->current($module, $plan->approvedRevision->data);
            abort_unless($plan->approvedRevision->data['fields']['owner_user_id'] === $actor->id || app(ComplianceAccess::class)->canEdit($module, $actor), 403);
            $id = DB::table('treatment_updates')->insertGetId(['record_id' => $plan->id, 'revision_id' => $plan->approved_revision_id, 'execution_state' => $input['execution_state'], 'evidence_reference' => $input['evidence_reference'] ?? null, 'observed_at' => $input['observed_at'], 'notes' => $input['notes'], 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'created_at' => now(), 'updated_at' => now()]);
            $plan->update(['version' => $plan->version + 1]);
            $this->guard->event($module, $actor, 'record', $plan->id, 'execution_recorded', $input['notes'], ['revision_id' => $plan->approved_revision_id, 'update_id' => $id, 'execution_state' => $input['execution_state']]);
        }, 3);
    }

    public function request(ClientModule $module, IsmsRecord $risk, ClientUser $actor, array $input): void
    {
        DB::transaction(function () use ($module, $risk, $actor, $input): void {
            [$module,$actor] = $this->guard->lock($module, $actor, 'decision');
            $risk = $this->guard->approved($module, $risk->id, 'risks');
            $this->records->exact($risk, $input);
            abort_unless($risk->status === 'approved' && $risk->latest_revision_id === $risk->approved_revision_id, 409, 'Finish review of proposed changes before risk acceptance.');
            abort_unless($risk->approvedRevision->data['fields']['owner_user_id'] === $actor->id, 403, 'Only the named risk owner requests acceptance.');
            $observation = null;
            if (! empty($input['observation_revision_id'])) {
                $observation = IsmsRecord::where('client_module_id', $module->id)->where('kind', 'observations')->whereHas('approvedRevision', fn ($q) => $q->where('data->fields->parent_id', $risk->id))->where('approved_revision_id', $input['observation_revision_id'])->firstOrFail();
                $this->guard->current($module, $observation->approvedRevision->data);
            }
            $method = $this->guard->method($module);
            $id = DB::table('risk_acceptances')->insertGetId(['client_id' => $module->client_id, 'client_module_id' => $module->id, 'risk_id' => $risk->id, 'risk_revision_id' => $risk->approved_revision_id, 'observation_revision_id' => $observation?->approved_revision_id, 'method_id' => $method->id, 'owner_id' => $actor->id, 'owner_name' => $actor->name, 'authority_id' => $method->acceptance_authority_user_id, 'reason' => $input['reason'], 'expires_at' => $input['expires_at'], 'created_at' => now(), 'updated_at' => now()]);
            $risk->update(['version' => $risk->version + 1]);
            $this->guard->event($module, $actor, 'acceptance', $id, 'owner_requested_acceptance', $input['reason'], ['revision_id' => $risk->approved_revision_id]);
        }, 3);
    }

    public function decision(ClientModule $module, int $id, ClientUser $actor, array $input, string $action): void
    {
        DB::transaction(function () use ($module, $id, $actor, $input, $action): void {
            [$module,$actor] = $this->guard->lock($module, $actor, 'decision');
            $request = DB::table('risk_acceptances')->where('client_module_id', $module->id)->where('id', $id)->lockForUpdate()->firstOrFail();
            if ($action === 'revoke') {
                abort_unless(in_array($actor->id, [$request->owner_id, $request->authority_id], true), 403);
                abort_if(DB::table('isms_events')->where('subject_type', 'acceptance')->where('subject_id', $id)->where('action', 'revoked')->exists(), 409);
                $this->guard->event($module, $actor, 'acceptance', $id, 'revoked', $input['reason']);

                return;
            }
            abort_unless($actor->id === $request->authority_id, 403, 'Only the confirmed acceptance authority can decide.');
            abort_if(DB::table('risk_acceptance_decisions')->where('acceptance_id', $id)->exists(), 409, 'This request already has an authority decision.');
            $this->assertAcceptanceCurrent($module, $request);
            DB::table('risk_acceptance_decisions')->insert(['acceptance_id' => $id, 'decision' => $action === 'approve' ? 'approved' : 'rejected', 'actor_id' => $actor->id, 'actor_name' => $actor->name, 'reason' => $input['reason'], 'created_at' => now(), 'updated_at' => now()]);
            $this->guard->event($module, $actor, 'acceptance', $id, $action === 'approve' ? 'authority_approved' : 'authority_rejected', $input['reason']);
        }, 3);
    }

    private function assertAcceptanceCurrent(ClientModule $module, object $request): void
    {
        abort_if(now()->startOfDay()->gte(Carbon::parse($request->expires_at)), 409, 'Acceptance expired.');
        abort_if(DB::table('isms_events')->where('subject_type', 'acceptance')->where('subject_id', $request->id)->where('action', 'revoked')->exists(), 409, 'Acceptance revoked.');
        $risk = $this->guard->approved($module, $request->risk_id, 'risks');
        abort_unless($risk->approved_revision_id === $request->risk_revision_id && $risk->approvedRevision->data['fields']['owner_user_id'] === $request->owner_id && $this->guard->method($module)->id === $request->method_id, 409, 'Acceptance source changed.');
        $this->guard->user($module, $request->owner_id);
        $this->guard->user($module, $request->authority_id);
        if ($request->observation_revision_id) {
            $observation = IsmsRecord::where('client_module_id', $module->id)->whereHas('approvedRevision', fn ($q) => $q->where('data->fields->parent_id', $risk->id))->where('kind', 'observations')->where('approved_revision_id', $request->observation_revision_id)->first();
            abort_unless($observation, 409, 'Observation changed.');
            $this->guard->current($module, $observation->approvedRevision->data);
        }
    }

    public function status(ClientModule $module, object $request): string
    {
        if (now()->startOfDay()->gte(Carbon::parse($request->expires_at))) {
            return 'Expired';
        }
        if (DB::table('isms_events')->where('subject_type', 'acceptance')->where('subject_id', $request->id)->where('action', 'revoked')->exists()) {
            return 'Revoked';
        }
        try {
            $this->assertAcceptanceCurrent($module, $request);
        } catch (\Throwable) {
            return 'Source changed — reassessment required';
        }
        $decision = DB::table('risk_acceptance_decisions')->where('acceptance_id', $request->id)->first();

        return ! $decision ? 'Awaiting acceptance authority' : ($decision->decision === 'approved' ? 'Effective client acceptance' : 'Rejected');
    }
}
