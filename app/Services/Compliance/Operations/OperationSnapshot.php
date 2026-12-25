<?php

namespace App\Services\Compliance\Operations;

use App\Models\ClientModule;
use App\Models\OperationalCase;

class OperationSnapshot
{
    public function capture(ClientModule $module): array
    {
        $query = OperationalCase::where('client_id', $module->client_id)->where('client_module_id', $module->id);
        $area = ['total' => (clone $query)->count(), 'kinds' => [], 'references' => [], 'details_summarised' => true, 'byte_limit' => 65536, 'reference_limit' => 100, 'omitted_references' => 0, 'truncated' => false, 'captured_effective_exceptions' => 0, 'limitations' => 'Current position at capture time only. Effectiveness is recorded per captured exception; omitted records are not assumed effective. Request approvals and actual closures are separate. Narratives are shortened; exact source records retain full evidence and decision bases.'];
        foreach (OperationFields::KINDS as $kind => $label) {
            $area['kinds'][$kind] = ['total' => (clone $query)->where('kind', $kind)->count(), 'states' => (clone $query)->where('kind', $kind)->select('status')->selectRaw('COUNT(*) AS total')->groupBy('status')->pluck('total', 'status')->map(fn ($n) => (int) $n)->all()];
        }
        foreach ((clone $query)->with('latestRevision', 'approvedRequest', 'closedRevision')->latest('id')->limit(100)->get() as $case) {
            $request = $case->approvedRequest;
            $closure = $case->closedRevision;
            $reference = ['id' => $case->id, 'kind' => $case->kind, 'title' => mb_strimwidth($case->title, 0, 256, '…'), 'status' => $case->status, 'effective_status' => $case->effectiveStatus(), 'exception_effective' => $case->exceptionEffective(), 'owner_name' => mb_strimwidth($case->owner_name, 0, 256, '…'), 'authority_name' => mb_strimwidth($case->authority_name, 0, 256, '…'), 'due_date' => $case->due_date->toDateString(), 'timezone' => $case->timezone, 'expires_at' => $case->expires_at?->utc()->toIso8601String(), 'approved_request_id' => $request?->id, 'request_hash' => $request?->content_hash, 'latest_revision_id' => $case->latest_revision_id, 'latest_hash' => $case->latestRevision?->content_hash, 'closed_revision_id' => $closure?->id, 'closure_hash' => $closure?->content_hash, 'outcome' => $closure?->data['fields']['outcome'] ?? null, 'performed_on' => $closure?->data['fields']['performed_on'] ?? null, 'observations' => mb_strimwidth($closure?->data['fields']['observations'] ?? '', 0, 512, '…'), 'limitations' => mb_strimwidth($closure?->data['fields']['limitations'] ?? '', 0, 512, '…')];
            $area['references'][] = $reference;
            if (strlen(json_encode($area, JSON_THROW_ON_ERROR)) > 64000) {
                array_pop($area['references']);
                break;
            }
            if ($reference['exception_effective']) {
                $area['captured_effective_exceptions']++;
            }
        }
        $area['omitted_references'] = $area['total'] - count($area['references']);
        $area['truncated'] = $area['omitted_references'] > 0;

        return ['operations' => $area];
    }
}
