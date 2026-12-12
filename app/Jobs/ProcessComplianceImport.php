<?php

namespace App\Jobs;

use App\Models\ClientModule;
use App\Models\ClientUser;
use App\Models\ComplianceImport;
use App\Models\ImportSource;
use App\Services\Compliance\ComplianceAccess;
use App\Services\Compliance\Imports\ImportRejected;
use App\Services\Compliance\Imports\LabelledFacts;
use App\Services\Compliance\Imports\LocalDocumentText;
use App\Services\Compliance\Imports\SafeArchive;
use App\Services\PrivateFileScanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProcessComplianceImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 75;

    public bool $failOnTimeout = true;

    public function __construct(public int $importId) {}

    public function handle(PrivateFileScanner $scanner, SafeArchive $archives, LocalDocumentText $text, LabelledFacts $facts, ComplianceAccess $access): void
    {
        $token = (string) Str::uuid();
        $batch = DB::transaction(function () use ($token) {
            $batch = ComplianceImport::whereKey($this->importId)->lockForUpdate()->first();
            if (! $batch || $batch->status !== 'queued') {
                return null;
            }
            $batch->update(['status' => 'processing', 'attempt_token' => $token, 'started_at' => now(), 'version' => $batch->version + 1]);

            return $batch;
        });
        if (! $batch) {
            return;
        }
        $start = microtime(true);
        $seen = [];
        $results = [];
        $proposals = [];
        $bytes = 0;
        $units = 0;
        $count = 0;
        $expanded = 0;
        try {
            $this->checkAccess($batch, $access);
            foreach ($batch->sources()->where('is_upload', true)->get() as $upload) {
                $this->active($token, $start);
                if (strtolower(pathinfo($upload->original_name, PATHINFO_EXTENSION)) !== 'zip') {
                    $results[$upload->id] = $this->parse($upload, $scanner, $text, $facts, $seen, $proposals, $bytes, $units);

                    continue;
                }
                $scan = $this->scan($upload, $scanner);
                $entries = $archives->read(Storage::disk('local')->path($upload->stored_path));
                $blocked = false;
                foreach ($entries as $name => $body) {
                    $this->active($token, $start);
                    $expanded += strlen($body);
                    $count++;
                    if ($count > config('imports.max_members') || $expanded > config('imports.max_expanded_bytes')) {
                        throw new ImportRejected('The batch exceeds total archive limits.');
                    }
                    // Persist the attempt path under a short lock before writing, so cancellation/disposal can reconcile it.
                    $source = DB::transaction(function () use ($batch, $token, $name, $body) {
                        $current = ComplianceImport::whereKey($batch->id)->lockForUpdate()->firstOrFail();
                        $this->assertAttempt($current, $token);
                        $path = 'compliance-imports/'.$batch->client_id.'/'.$batch->id.'/attempts/'.$token.'/'.Str::uuid().'.member';
                        $source = $batch->sources()->create(['client_id' => $batch->client_id, 'original_name' => $name, 'stored_path' => $path, 'sha256' => hash('sha256', $body), 'size_bytes' => strlen($body)]);
                        if (! Storage::disk('local')->put($path, $body)) {
                            throw new ImportRejected('An archive member could not be stored privately.');
                        }

                        return $source;
                    });
                    $result = $this->parse($source, $scanner, $text, $facts, $seen, $proposals, $bytes, $units);
                    if ($result['status'] === 'quarantined') {
                        $blocked = true;
                    }
                    $results[$source->id] = $result;
                }
                $results[$upload->id] = ['status' => $blocked ? 'quarantined' : 'archive', 'scan_status' => $blocked ? 'failed' : $scan, 'message' => $blocked ? 'Archive download quarantined because a member was blocked. Safe extracted suggestions remain reviewable.' : count($entries).' members inspected.', 'units' => null];
            }
            $this->active($token, $start);
            DB::transaction(function () use ($token, $results, $proposals, $access): void {
                $current = ComplianceImport::whereKey($this->importId)->lockForUpdate()->firstOrFail();
                $this->assertAttempt($current, $token);
                $this->checkAccess($current, $access);
                foreach ($results as $id => $result) {
                    $current->sources()->findOrFail($id)->update($result);
                }
                $current->candidates()->delete();
                foreach ($proposals as $candidate) {
                    $current->candidates()->create(['client_id' => $current->client_id, ...$candidate]);
                }
                $readable = collect($results)->where('status', 'extracted')->count();
                $current->update(['status' => $readable ? 'needs_review' : 'failed', 'message' => $readable ? 'Review suggestions, conflicts and the file report. Missing information needs manual completion.' : 'No readable sources. Inspect the report and upload a supported text export.', 'version' => $current->version + 1]);
            });
        } catch (Throwable $e) {
            DB::transaction(function () use ($token, $e): void {
                $current = ComplianceImport::whereKey($this->importId)->lockForUpdate()->first();
                if ($current && $current->status === 'processing' && $current->attempt_token === $token) {
                    $current->candidates()->delete();
                    $current->update(['status' => 'failed', 'message' => $e instanceof ImportRejected ? $e->getMessage() : 'Processing could not complete. Retry or upload a text export.', 'version' => $current->version + 1]);
                }
            });
        }
        // Hard termination is reconciled by retry/expiry using the batch's private directory, not only source rows.
    }

    private function active(string $token, float $start): void
    {
        if (microtime(true) - $start > config('imports.budget_seconds')) {
            throw new ImportRejected('Processing exceeded the batch time limit. Split the pack.');
        }
        $this->assertAttempt(ComplianceImport::findOrFail($this->importId), $token);
    }

    private function assertAttempt(ComplianceImport $batch, string $token): void
    {
        if ($batch->status !== 'processing' || $batch->attempt_token !== $token || $batch->raw_disposed_at || $batch->working_disposed_at) {
            throw new ImportRejected('This extraction attempt was cancelled or replaced.');
        }
    }

    private function checkAccess(ComplianceImport $batch, ComplianceAccess $access): void
    {
        // In final promotion these are locking current reads, including under MariaDB repeatable-read.
        $module = ClientModule::whereKey($batch->client_module_id)->lockForUpdate()->first();
        $actor = ClientUser::whereKey($batch->uploaded_by)->lockForUpdate()->first();
        if (! $module || ! $actor || ! $access->canEdit($module, $actor) || $module->onboarding_status === 'in_review' || $batch->raw_expires_at->isPast() || $batch->review_expires_at->isPast() || $batch->raw_disposed_at) {
            throw new ImportRejected('Processing stopped because access changed, activation is in review, or sources expired.');
        }
    }

    private function scan(ImportSource $source, PrivateFileScanner $scanner): string
    {
        $result = $scanner->scan(Storage::disk('local')->path($source->stored_path));
        if (in_array($result['status'], ['failed', 'error'], true) || ($result['status'] !== 'passed' && config('documents.require_malware_scan'))) {
            throw new ImportRejected('Source scan blocked processing. Ask your administrator to inspect the file.');
        }

        return $result['status'];
    }

    private function parse(ImportSource $source, PrivateFileScanner $scanner, LocalDocumentText $text, LabelledFacts $facts, array &$seen, array &$proposals, int &$bytes, int &$units): array
    {
        try {
            $scan = $this->scan($source, $scanner);
        } catch (Throwable) {
            return ['status' => 'quarantined', 'scan_status' => 'failed', 'units' => null, 'message' => 'The source failed scanning and is quarantined.'];
        }
        if (isset($seen[$source->sha256])) {
            return ['status' => 'duplicate', 'scan_status' => $scan, 'units' => null, 'message' => 'Exact duplicate; no extra suggestions.'];
        }
        if (! in_array(strtolower(pathinfo($source->original_name, PATHINFO_EXTENSION)), ['txt', 'csv', 'pdf', 'docx', 'xlsx', 'png', 'jpg', 'jpeg'], true)) {
            return ['status' => 'unsupported', 'scan_status' => $scan, 'units' => null, 'message' => 'Unsupported format or nested archive; convert before upload.'];
        }
        try {
            $content = $text->extract(Storage::disk('local')->path($source->stored_path), strtolower(pathinfo($source->original_name, PATHINFO_EXTENSION)));
        } catch (Throwable $e) {
            return ['status' => 'unreadable', 'scan_status' => $scan, 'units' => null, 'message' => $e instanceof ImportRejected ? $e->getMessage() : 'Local parsing failed; provide a text export.'];
        }
        $bytes += array_sum(array_map(fn ($u) => strlen($u['text']), $content));
        $units += count($content);
        if ($bytes > config('imports.max_batch_text_bytes') || $units > config('imports.max_units')) {
            throw new ImportRejected('The batch exceeds total extracted-text limits. Split the pack.');
        }
        $suggestions = $facts->extract($content);
        if (count($proposals) + count($suggestions) > config('imports.max_candidates')) {
            throw new ImportRejected('Too many suggestions for one review. Split the pack.');
        }
        foreach ($suggestions as $candidate) {
            $proposals[] = ['source_id' => $source->id, ...$candidate];
        }
        $seen[$source->sha256] = true;

        return ['status' => 'extracted', 'scan_status' => $scan, 'units' => $content, 'message' => count($suggestions).' labelled suggestions; review other information manually.'];
    }

    public function failed(?Throwable $exception): void
    {
        // Laravel recreates this object for failure callbacks without the claimed attempt token.
        // A late callback must not fail a replacement attempt. Stalled leases expose manual retry after three minutes.
    }
}
