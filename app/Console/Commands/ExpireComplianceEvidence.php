<?php

namespace App\Console\Commands;

use App\Models\ClientModule;
use App\Models\EvidenceArtifact;
use App\Models\EvidenceItem;
use App\Services\Compliance\Evidence\EvidenceStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExpireComplianceEvidence extends Command
{
    protected $signature = 'compliance:expire-evidence';

    protected $description = 'Dispose expired private local evidence artifacts unless a hold applies; retain decision history.';

    public function handle(): int
    {
        if (config('filesystems.disks.local.driver') !== 'local') {
            $this->error('Evidence requires local storage.');

            return self::FAILURE;
        }
        $failed = false;
        $disposed = 0;
        $unclassified = 0;
        EvidenceArtifact::whereNull('disposed_at')->where('expires_at', '<=', now())->orderBy('id')->chunkById(100, function ($artifacts) use (&$failed, &$disposed, &$unclassified) {
            foreach ($artifacts as $candidate) {
                if (! EvidenceStorage::owns($candidate->stored_path)) {
                    $unclassified++;

                    continue;
                }
                try {
                    DB::transaction(function () use ($candidate, &$disposed) {
                        $item = EvidenceItem::findOrFail($candidate->evidence_item_id);
                        ClientModule::whereKey($item->client_module_id)->lockForUpdate()->firstOrFail();
                        $item = EvidenceItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
                        $artifact = EvidenceArtifact::whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                        if ($item->on_hold || $artifact->disposed_at || $artifact->expires_at->isFuture()) {
                            return;
                        }
                        $disk = Storage::disk('local');
                        if ($disk->exists($artifact->stored_path) && ! $disk->delete($artifact->stored_path)) {
                            throw new \RuntimeException('File disposal failed.');
                        }
                        $artifact->update(['disposed_at' => now()]);
                        DB::table('isms_events')->insert(['client_id' => $item->client_id, 'client_module_id' => $item->client_module_id, 'subject_type' => 'evidence', 'subject_id' => $item->id, 'action' => 'artifact_disposed', 'actor_name' => 'Local retention scheduler', 'reason' => 'Selected evidence retention elapsed.', 'metadata' => json_encode(['artifact_id' => $artifact->id, 'sha256' => $artifact->sha256]), 'created_at' => now(), 'updated_at' => now()]);
                        $disposed++;
                    });
                } catch (\Throwable) {
                    $failed = true;
                    $this->error('Evidence artifact '.$candidate->id.' disposal failed; will retry.');
                }
            }
        });
        try {
            $disk = Storage::disk('local');
            $root = EvidenceStorage::root();
            foreach ($disk->allFiles($root) as $path) {
                if (! preg_match('~^'.preg_quote($root, '~').'/(\d+)/(\d+)/[a-f0-9-]{36}\.artifact$~D', $path, $parts) || $disk->lastModified($path) >= now()->subDay()->timestamp) {
                    continue;
                }
                DB::transaction(function () use ($path, $parts, $disk) {
                    $item = EvidenceItem::whereKey((int) $parts[2])->where('client_id', (int) $parts[1])->first();
                    if ($item) {
                        ClientModule::whereKey($item->client_module_id)->lockForUpdate()->firstOrFail();
                        $item = EvidenceItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
                        if ($item->on_hold) {
                            return;
                        }
                    }
                    if (EvidenceArtifact::where('stored_path', $path)->exists()) {
                        return;
                    }
                    if (! $disk->delete($path)) {
                        throw new \RuntimeException('Orphan disposal failed.');
                    }
                });
            }
        } catch (\Throwable) {
            $failed = true;
            $this->error('Abandoned evidence file cleanup failed; will retry.');
        }
        $this->info($disposed.' evidence artifacts disposed; decision history retained.');
        if ($unclassified) {
            $this->warn($unclassified.' legacy/differently namespaced artifacts preserved. Establish storage ownership before migrating disposal.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
