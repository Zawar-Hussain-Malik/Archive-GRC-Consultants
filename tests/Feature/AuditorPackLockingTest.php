<?php

namespace Tests\Feature;

use App\Models\AuditPackShare;
use App\Services\Compliance\Packs\PackWorkflow;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\EvidenceFixtures;
use Tests\Support\IsmsWorkspace;
use Tests\TestCase;

class AuditorPackLockingTest extends TestCase
{
    use DatabaseTruncation;
    use EvidenceFixtures;
    use IsmsWorkspace;

    protected function beforeTruncatingDatabase(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Real row-lock waits require the isolated MariaDB integration database.');
        }
        // Module definitions are installed by migrations; ordinary truncation
        // would erase them when this follows transactional workflow tests.
        RefreshDatabaseState::$migrated = false;
    }

    public function test_attachment_waiting_for_programme_lock_observes_committed_revocation(): void
    {
        $worker = null;
        $ready = tempnam(sys_get_temp_dir(), 'pack-lock-');
        try {
            [$client, $owner, $module] = $this->workspace();
            $this->retention($client, $owner);
            $evidence = $this->upload($module);
            $this->approveEvidence($module, $evidence);
            $reader = $client->clientUsers()->create(['name' => 'Lock test auditor', 'email' => 'lock-reader@example.test', 'password' => 'Synthetic-lock!2026', 'role' => 'auditor', 'is_active' => true]);
            $workflow = app(PackWorkflow::class);
            $pack = $workflow->create($module, $owner, ['request_key' => (string) Str::uuid(), 'title' => 'Lock-wait regression', 'purpose' => 'Check committed revocation after a real lock wait.', 'audience' => 'Synthetic auditor', 'confidentiality' => 'Synthetic confidential', 'period_start' => now()->subMonth()->toDateString(), 'period_end' => now()->toDateString(), 'limitations' => 'Only synthetic evidence is selected.', 'authority_user_id' => $owner->id, 'authority_role' => 'Client authority', 'authority_basis' => 'Synthetic release mandate.', 'sections' => ['evidence'], 'reason' => 'Synthetic capture.']);
            $token = function () use ($pack): array {
                $pack->refresh();

                return ['pack_id' => $pack->id, 'version' => $pack->version, 'revision_id' => $pack->latest_revision_id, 'content_hash' => $pack->latestRevision->content_hash, 'confirm' => 1, 'confirm_authority' => 1, 'confirm_limitations' => 1, 'confirm_share' => 1, 'decision_basis' => 'Synthetic authority reviewed omissions.', 'reason' => 'Synthetic exact action.'];
            };
            foreach (['submit', 'approve'] as $action) {
                $workflow->action($module, $owner, $pack, $action, $token());
            }
            $workflow->action($module, $owner, $pack, 'share', [...$token(), 'recipient_id' => $reader->id, 'expires_at' => now()->utc()->addDay()->format('Y-m-d\TH:i')], $pack->approved_revision_id);
            $share = AuditPackShare::where('pack_id', $pack->id)->firstOrFail();
            DB::beginTransaction();
            DB::table('client_modules')->where('id', $module->id)->lockForUpdate()->first();
            $worker = new Process([PHP_BINARY, base_path('tests/Support/PackDownloadWorker.php')], base_path(), ['APP_ENV' => 'testing']);
            $worker->setTimeout(15)->setInput(json_encode(['connection' => DB::connection()->getConfig(), 'storage_root' => config('filesystems.disks.local.root'), 'actor_id' => $reader->id, 'share_id' => $share->id, 'evidence_id' => $evidence->fresh()->approved_revision_id, 'ready' => $ready], JSON_THROW_ON_ERROR));
            $worker->start();
            $waiting = false;
            $deadline = microtime(true) + 8;
            do {
                $connection = trim(file_get_contents($ready));
                if (ctype_digit($connection)) {
                    // A user may inspect its own sessions without global PROCESS privileges.
                    $waiting = collect(DB::select('SHOW FULL PROCESSLIST'))->contains(fn ($row) => (int) $row->Id === (int) $connection && str_contains(strtolower($row->Info ?? ''), 'client_modules') && str_contains(strtolower($row->Info ?? ''), 'for update'));
                }
                if (! $waiting) {
                    usleep(50000);
                }
            } while (! $waiting && $worker->isRunning() && microtime(true) < $deadline);
            $this->assertTrue($waiting, 'Download worker must demonstrably wait for the programme lock. '.$worker->getErrorOutput());
            DB::table('audit_pack_shares')->where('id', $share->id)->update(['revoked_at' => now()->utc()]);
            DB::commit();
            $worker->wait();
            $this->assertTrue($worker->isSuccessful(), $worker->getErrorOutput());
            $this->assertSame('404', trim($worker->getOutput()), 'A download unblocked after committed revocation must serve no bytes.');
        } finally {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($worker?->isRunning()) {
                $worker->stop();
            }
            // This synthetic account must not trigger the intentional operator rollback guard.
            DB::table('client_users')->where('role', 'auditor')->update(['role' => 'viewer']);
            RefreshDatabaseState::$migrated = false;
            unlink($ready);
        }
    }
}
