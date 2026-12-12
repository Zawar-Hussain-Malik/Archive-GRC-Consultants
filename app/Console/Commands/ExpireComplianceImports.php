<?php

namespace App\Console\Commands;

use App\Models\ComplianceImport;
use App\Services\Compliance\Imports\ImportWorkflow;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireComplianceImports extends Command
{
    protected $signature = 'compliance:expire-imports';

    protected $description = 'Dispose of expired private import originals and extracted working material; honour holds.';

    public function handle(ImportWorkflow $workflow): int
    {
        $failures = 0;
        ComplianceImport::where('on_hold', false)->where(function ($q): void {
            $q->where(fn ($q) => $q->whereNull('raw_disposed_at')->where('raw_expires_at', '<=', now()))->orWhere(fn ($q) => $q->whereNull('working_disposed_at')->where('review_expires_at', '<=', now()));
        })->chunkById(100, function ($batches) use ($workflow, &$failures): void {
            foreach ($batches as $batch) {
                try {
                    DB::transaction(function () use ($batch, $workflow): void {
                        $batch = ComplianceImport::whereKey($batch->id)->lockForUpdate()->firstOrFail();
                        if ($batch->on_hold) {
                            return;
                        }
                        $workflow->dispose($batch, $batch->raw_expires_at->isPast(), $batch->review_expires_at->isPast());
                        if ($batch->working_disposed_at && ! in_array($batch->status, ['accepted', 'cancelled'], true)) {
                            $batch->update(['status' => 'expired', 'version' => $batch->version + 1]);
                        }
                        DB::table('compliance_events')->insert(['client_id' => $batch->client_id, 'client_module_id' => $batch->client_module_id, 'actor_type' => 'system', 'actor_name' => 'Import retention worker', 'action' => 'import_retention_disposed', 'metadata' => json_encode(['import_id' => $batch->id, 'raw' => (bool) $batch->raw_disposed_at, 'working' => (bool) $batch->working_disposed_at]), 'created_at' => now(), 'updated_at' => now()]);
                    });
                } catch (\Throwable) {
                    $failures++;
                    $this->error('Import '.$batch->id.' disposal incomplete; retry required.');
                }
            }
        });
        $this->info('Import expiry processed; failures: '.$failures);

        return $failures ? self::FAILURE : self::SUCCESS;
    }
}
