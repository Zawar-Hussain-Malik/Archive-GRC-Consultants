<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentVersionRequest;
use App\Models\DocumentVersion;
use App\Models\Engagement;
use App\Models\EngagementDeliverable;
use App\Services\DocumentStorageService;
use App\Services\PortalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentVersionController extends Controller
{
    public function store(StoreDocumentVersionRequest $request, Engagement $engagement, EngagementDeliverable $deliverable, DocumentStorageService $documents, PortalNotificationService $notifications): RedirectResponse
    {
        $this->ensureRelated($engagement, $deliverable);
        abort_if($engagement->isLocked(), 423, 'Completed engagements must be reopened before uploading documents.');

        $version = $documents->upload($request->file('document'), $deliverable, $request->user()->id, $request->validated('release_notes'));
        $this->logAccess($request, $version, 'upload');

        if (! $version->isAccessible()) {
            return back()->withErrors(['document' => 'The file was stored in quarantine but is unavailable because its security scan did not pass.']);
        }

        if ($deliverable->client_visible) {
            $notifications->notifyClient($engagement->client, 'document_uploaded', 'New document: '.$deliverable->title, 'Version '.$version->version_number.' is available in '.$engagement->focusLabel().'.', route('portal.engagements.show', $engagement), ['engagement_id' => $engagement->id, 'deliverable_id' => $deliverable->id, 'version_id' => $version->id]);
        }

        return back()->with('success', 'Document version '.$version->version_number.' uploaded securely.');
    }

    public function preview(Request $request, DocumentVersion $version): StreamedResponse
    {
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
        abort_unless($version->isAccessible(), 423, 'This document has not passed the required security controls.');
        $this->logAccess($request, $version, 'download');

        return Storage::disk($version->disk)->download($version->stored_path, $version->original_name, [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function makeCurrent(Engagement $engagement, EngagementDeliverable $deliverable, DocumentVersion $version, DocumentStorageService $documents): RedirectResponse
    {
        $this->ensureRelated($engagement, $deliverable);
        abort_unless($version->engagement_deliverable_id === $deliverable->id, 404);
        abort_if($engagement->isLocked(), 423, 'Completed engagements must be reopened before changing document versions.');
        $documents->makeCurrent($version);

        return back()->with('success', 'Version '.$version->version_number.' is now current.');
    }

    private function ensureRelated(Engagement $engagement, EngagementDeliverable $deliverable): void
    {
        abort_unless($deliverable->engagement_id === $engagement->id, 404);
    }

    private function logAccess(Request $request, DocumentVersion $version, string $action): void
    {
        $version->accessLogs()->create([
            'admin_user_id' => $request->user()->id,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => str($request->userAgent())->limit(1000)->toString(),
        ]);
    }
}
