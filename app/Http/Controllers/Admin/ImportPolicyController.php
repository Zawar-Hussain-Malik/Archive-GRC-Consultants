<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ComplianceImport;
use App\Services\Compliance\ComplianceAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ImportPolicyController extends Controller
{
    public function store(Request $request, Client $client, ComplianceAudit $audit)
    {
        $data = $request->validate(['raw_days' => ['required', 'integer', 'min:1', 'max:3650'], 'review_days' => ['required', 'integer', 'min:1', 'max:3650'], 'reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $client, $audit, $data): void {
            DB::table('import_policies')->updateOrInsert(['client_id' => $client->id], [...$data, 'selected_by' => $request->user('web')->id, 'created_at' => now(), 'updated_at' => now()]);
            $audit->record($client->id, null, $request->user('web'), 'import_retention_selected', $data);
        });

        return back()->with('success', 'Import retention selected for future uploads. Existing disposal dates are unchanged.');
    }

    public function hold(Request $request, Client $client, ComplianceImport $importBatch, ComplianceAudit $audit)
    {
        abort_unless($importBatch->client_id === $client->id, 404);
        $request->validate(['on_hold' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $importBatch, $audit): void {
            $batch = ComplianceImport::whereKey($importBatch->id)->lockForUpdate()->firstOrFail();
            $batch->update(['on_hold' => $request->boolean('on_hold')]);
            $audit->record($batch->client_id, $batch->client_module_id, $request->user('web'), 'import_hold_changed', ['import_id' => $batch->id, 'on_hold' => $batch->on_hold, 'reason' => $request->string('reason')->toString()]);
        });

        return back()->with('success', 'Import disposal hold updated.');
    }
}
