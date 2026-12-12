<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentVersionController extends Controller
{
    public function preview(Request $request, DocumentVersion $version): StreamedResponse
    {
        $this->authorizeClientVersion($request, $version);
        abort_unless($version->isPreviewable(), 415, 'Online preview is not available for this document.');
        $this->logAccess($request, $version, 'preview');

        return Storage::disk($version->disk)->response($version->stored_path, $version->original_name, [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function download(Request $request, DocumentVersion $version): StreamedResponse
    {
        $this->authorizeClientVersion($request, $version);
        abort_unless($version->isAccessible(), 423, 'This document is not available.');
        $this->logAccess($request, $version, 'download');

        return Storage::disk($version->disk)->download($version->stored_path, $version->original_name, [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeClientVersion(Request $request, DocumentVersion $version): void
    {
        $version->loadMissing('deliverable.engagement');
        abort_unless($version->deliverable->client_visible, 404);
        abort_unless($version->deliverable->engagement->client_id === $request->user('client')->client_id, 404);
    }

    private function logAccess(Request $request, DocumentVersion $version, string $action): void
    {
        $version->accessLogs()->create([
            'client_user_id' => $request->user('client')->id,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => str($request->userAgent())->limit(1000)->toString(),
        ]);
    }
}
