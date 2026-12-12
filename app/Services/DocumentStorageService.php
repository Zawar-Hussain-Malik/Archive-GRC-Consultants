<?php

namespace App\Services;

use App\Models\DocumentVersion;
use App\Models\EngagementDeliverable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use Throwable;

class DocumentStorageService
{
    public function upload(UploadedFile $file, EngagementDeliverable $deliverable, int $adminUserId, ?string $releaseNotes): DocumentVersion
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream';
        $this->validateDetectedType($extension, $mimeType);

        $disk = config('documents.disk');
        $directory = implode('/', ['engagement-documents', $deliverable->engagement->client_id, $deliverable->engagement_id, $deliverable->id]);
        $storedName = Str::uuid().'.'.$extension;
        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $storedName);

        if (! $storedPath) {
            throw ValidationException::withMessages(['document' => 'The document could not be stored securely.']);
        }

        try {
            $version = DB::transaction(function () use ($deliverable, $adminUserId, $releaseNotes, $file, $disk, $storedPath, $extension, $mimeType): DocumentVersion {
                EngagementDeliverable::whereKey($deliverable->id)->lockForUpdate()->firstOrFail();
                $nextVersion = ((int) $deliverable->versions()->max('version_number')) + 1;

                return $deliverable->versions()->create([
                    'version_number' => $nextVersion,
                    'original_name' => basename($file->getClientOriginalName()),
                    'stored_path' => $storedPath,
                    'disk' => $disk,
                    'mime_type' => $mimeType,
                    'extension' => $extension,
                    'size_bytes' => $file->getSize(),
                    'sha256' => hash_file('sha256', Storage::disk($disk)->path($storedPath)),
                    'uploaded_by_admin_id' => $adminUserId,
                    'release_notes' => $releaseNotes,
                    'is_current' => false,
                    'scan_status' => 'pending',
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($storedPath);
            throw $exception;
        }

        $scan = $this->scan($version);
        $version->update([
            'scan_status' => $scan['status'],
            'scan_message' => $scan['message'],
            'scanned_at' => now(),
        ]);

        if ($version->fresh()->isAccessible()) {
            $this->makeCurrent($version);
        }

        return $version->fresh();
    }

    public function makeCurrent(DocumentVersion $version): void
    {
        abort_unless($version->isAccessible(), 422, 'Only a cleared document version can be made current.');

        DB::transaction(function () use ($version): void {
            $version->deliverable->versions()->where('id', '!=', $version->id)->update(['is_current' => false]);
            $version->update(['is_current' => true]);
        });
    }

    private function validateDetectedType(string $extension, string $mimeType): void
    {
        if (! in_array($extension, config('documents.allowed_extensions'), true)
            || ! in_array($mimeType, config('documents.allowed_mime_types'), true)) {
            throw ValidationException::withMessages([
                'document' => 'This file type is not permitted. Upload a PDF, Office document, CSV, text file, PNG, or JPEG.',
            ]);
        }
    }

    private function scan(DocumentVersion $version): array
    {
        $absolutePath = Storage::disk($version->disk)->path($version->stored_path);
        $contents = file_get_contents($absolutePath);

        if (is_string($contents) && str_contains($contents, 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE')) {
            return ['status' => 'failed', 'message' => 'Known antivirus test signature detected.'];
        }

        $scannerPath = config('documents.scanner_path');
        if (! $scannerPath) {
            return ['status' => 'unavailable', 'message' => 'No malware scanner is configured for this environment.'];
        }

        try {
            $process = new Process([$scannerPath, '--no-summary', $absolutePath]);
            $process->setTimeout(60);
            $process->run();

            return match ($process->getExitCode()) {
                0 => ['status' => 'passed', 'message' => 'No malware detected.'],
                1 => ['status' => 'failed', 'message' => trim($process->getOutput().$process->getErrorOutput()) ?: 'Malware detected.'],
                default => ['status' => 'error', 'message' => trim($process->getErrorOutput()) ?: 'The malware scan could not be completed.'],
            };
        } catch (Throwable $exception) {
            report($exception);

            return ['status' => 'error', 'message' => 'The malware scanner could not be started.'];
        }
    }
}
