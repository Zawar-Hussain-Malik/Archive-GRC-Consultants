<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\EvidenceItem;
use App\Models\User;
use App\Services\Compliance\ComplianceAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvidencePolicyController extends Controller
{
    private function admin(Request $request): User
    {
        $actor = User::whereKey($request->user('web')->id)->lockForUpdate()->firstOrFail();
        abort_unless($actor->is_active && $actor->isAdmin(), 403);

        return $actor;
    }

    public function store(Request $request, Client $client, ComplianceAudit $audit)
    {
        $data = $request->validate(['retention_days' => ['required', 'integer', 'min:1', 'max:3650'], 'reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $client, $audit, $data) {
            $actor = $this->admin($request);
            Client::whereKey($client->id)->lockForUpdate()->firstOrFail();
            DB::table('evidence_policies')->updateOrInsert(['client_id' => $client->id], [...$data, 'selected_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
            $audit->record($client->id, null, $actor, 'evidence_retention_selected', $data);
        });

        return back()->with('success', 'Evidence retention selected for future files. Existing disposal dates are unchanged.');
    }

    public function hold(Request $request, Client $client, EvidenceItem $evidence, ComplianceAudit $audit)
    {
        abort_unless($evidence->client_id === $client->id, 404);
        $data = $request->validate(['on_hold' => ['required', 'boolean'], 'hold_version' => ['required', 'integer', 'min:0'], 'reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $client, $evidence, $audit, $data) {
            $actor = $this->admin($request);
            $item = EvidenceItem::whereKey($evidence->id)->lockForUpdate()->firstOrFail();
            abort_unless($item->hold_version === (int) $data['hold_version'], 409, 'The disposal hold changed. Reload and review the current hold before releasing or changing it.');
            $item->update(['on_hold' => (bool) $data['on_hold'], 'hold_version' => $item->hold_version + 1]);
            $audit->record($client->id, $item->client_module_id, $actor, 'evidence_hold_changed', ['item_id' => $item->id, ...$data]);
        });

        return back()->with('success', 'Evidence disposal hold updated.');
    }
}
