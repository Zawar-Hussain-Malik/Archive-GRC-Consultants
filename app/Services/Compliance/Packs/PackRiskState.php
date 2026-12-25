<?php

namespace App\Services\Compliance\Packs;

use App\Models\ClientModule;
use App\Models\IsmsRecord;
use App\Models\IsmsRevision;
use App\Services\Compliance\Registers\RegisterGuard;
use App\Services\Compliance\Registers\RiskDecisions;
use Illuminate\Support\Facades\DB;

class PackRiskState
{
    public function __construct(private RegisterGuard $guard, private RiskDecisions $decisions) {}

    public function capture(ClientModule $module, IsmsRecord $record, IsmsRevision $revision): array
    {
        $result = ['decision_limit' => 100, 'decision_limitations' => 'Register/plan approval, owner-reported implementation, approved observed residual assessments and client risk acceptance are separate. These lists retain exact source revisions; omitted history is disclosed.'];
        if ($record->kind === 'risks') {
            $q = DB::table('risk_acceptances')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('risk_id', $record->id)->where('risk_revision_id', $revision->id);
            $total = (clone $q)->count();
            $items = [];
            foreach ($q->orderByDesc('id')->limit(100)->get() as $request) {
                $decision = DB::table('risk_acceptance_decisions')->where('acceptance_id', $request->id)->first(['id', 'decision', 'actor_id', 'actor_name', 'reason', 'created_at']);
                $revocation = DB::table('isms_events')->where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('subject_type', 'acceptance')->where('subject_id', $request->id)->where('action', 'revoked')->orderBy('id')->first(['id', 'actor_id', 'actor_name', 'reason', 'created_at']);
                $item = ['id' => $request->id, 'risk_revision_id' => $request->risk_revision_id, 'method_id' => $request->method_id, 'observation_revision_id' => $request->observation_revision_id, 'owner_id' => $request->owner_id, 'owner_name' => $request->owner_name, 'authority_id' => $request->authority_id, 'reason' => $request->reason, 'expires_at' => $request->expires_at, 'requested_at' => $request->created_at, 'state_at_capture' => $this->decisions->status($module, $request), 'authority_decision' => $decision ? (array) $decision : null, 'revocation' => $revocation ? (array) $revocation : null];
                $item['state_hash'] = $this->guard->hash($item);
                $items[] = $item;
            }
            $result['risk_acceptances'] = ['total' => $total, 'omitted' => $total - count($items), 'items' => $items];
        } else {
            $q = DB::table('treatment_updates')->where('record_id', $record->id)->where('revision_id', $revision->id);
            $total = (clone $q)->count();
            $items = $q->orderByDesc('id')->limit(100)->get(['id', 'revision_id', 'execution_state', 'evidence_reference', 'observed_at', 'notes', 'actor_id', 'actor_name', 'created_at'])->map(fn ($r) => (array) $r)->all();
            $result['execution'] = ['kind' => 'owner_reported_execution', 'current_reported_state' => $items[0]['execution_state'] ?? 'not_recorded', 'total' => $total, 'omitted' => $total - count($items), 'items' => $items];
        }
        $field = $record->kind === 'risks' ? 'parent_id' : 'related_record_id';
        $q = IsmsRecord::where('client_id', $module->client_id)->where('client_module_id', $module->id)->where('kind', 'observations')->whereNotNull('approved_revision_id')->whereHas('approvedRevision', fn ($r) => $r->where('data->fields->'.$field, $record->id))->with('approvedRevision');
        $total = (clone $q)->count();
        $items = [];
        foreach ($q->orderByDesc('id')->limit(100)->get() as $observation) {
            $r = $observation->approvedRevision;
            $approval = DB::table('isms_decisions')->where('revision_id', $r->id)->where('content_hash', $r->content_hash)->first(['approved_by', 'approved_by_name', 'approved_at', 'content_hash']);
            abort_unless($approval, 409, 'A residual observation lost its exact approval.');
            $current = true;
            try {
                $this->guard->current($module, $r->data);
            } catch (\Throwable) {
                $current = false;
            }
            $items[] = ['id' => $observation->id, 'revision_id' => $r->id, 'source_hash' => $r->content_hash, 'data' => $r->data, 'approval' => (array) $approval, 'current_at_capture' => $current];
        }
        $result['residual_observations'] = ['total' => $total, 'omitted' => $total - count($items), 'items' => $items];

        return $result;
    }
}
