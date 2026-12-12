<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEngagementDeliverableRequest;
use App\Models\Engagement;
use App\Models\EngagementDeliverable;
use App\Services\PortalNotificationService;
use Illuminate\Http\RedirectResponse;

class EngagementDeliverableController extends Controller
{
    public function store(StoreEngagementDeliverableRequest $request, Engagement $engagement, PortalNotificationService $notifications): RedirectResponse
    {
        $this->ensureEditable($engagement);
        $deliverable = $engagement->deliverables()->create($this->payload($request->validated()));
        $engagement->recalculateProgress();
        $this->recordActivity($engagement, 'Deliverable added', $deliverable->title.' was added as '.$deliverable->categoryLabel().'.');
        if ($deliverable->client_visible) {
            $notifications->notifyClient($engagement->client, 'deliverable_added', 'New deliverable: '.$deliverable->title, $deliverable->categoryLabel().' added to '.$engagement->focusLabel().'.', route('portal.engagements.show', $engagement), ['engagement_id' => $engagement->id, 'deliverable_id' => $deliverable->id]);
        }

        return back()->with('success', 'Deliverable added.');
    }

    public function update(StoreEngagementDeliverableRequest $request, Engagement $engagement, EngagementDeliverable $deliverable, PortalNotificationService $notifications): RedirectResponse
    {
        $this->ensureRelated($engagement, $deliverable);
        $this->ensureEditable($engagement);
        $previousStatus = $deliverable->status;
        $deliverable->update($this->payload($request->validated()));
        $engagement->recalculateProgress();
        $this->recordActivity($engagement, 'Deliverable updated', $deliverable->title.' is now '.$deliverable->statusLabel().'.');
        if ($deliverable->client_visible && $deliverable->status !== $previousStatus) {
            $notifications->notifyClient($engagement->client, 'deliverable_status', $deliverable->title.' — '.$deliverable->statusLabel(), 'A deliverable in '.$engagement->focusLabel().' moved from '.str($previousStatus)->replace('_', ' ')->title().' to '.$deliverable->statusLabel().'.', route('portal.engagements.show', $engagement), ['engagement_id' => $engagement->id, 'deliverable_id' => $deliverable->id]);
        }

        return back()->with('success', 'Deliverable updated.');
    }

    public function destroy(Engagement $engagement, EngagementDeliverable $deliverable): RedirectResponse
    {
        $this->ensureRelated($engagement, $deliverable);
        $this->ensureEditable($engagement);
        abort_if($deliverable->versions()->exists(), 422, 'A deliverable with document history cannot be removed. Keep it for the audit trail.');
        $title = $deliverable->title;
        $deliverable->delete();
        $engagement->recalculateProgress();
        $this->recordActivity($engagement, 'Deliverable removed', $title.' was removed from the workspace.');

        return back()->with('success', 'Deliverable removed.');
    }

    private function payload(array $validated): array
    {
        return [
            ...$validated,
            'client_visible' => (bool) ($validated['client_visible'] ?? false),
            'sort_order' => $validated['sort_order'] ?? 0,
        ];
    }

    private function ensureEditable(Engagement $engagement): void
    {
        abort_if($engagement->isLocked(), 423, 'Completed engagements must be reopened before editing.');
    }

    private function ensureRelated(Engagement $engagement, EngagementDeliverable $deliverable): void
    {
        abort_unless($deliverable->engagement_id === $engagement->id, 404);
    }

    private function recordActivity(Engagement $engagement, string $subject, string $body): void
    {
        $engagement->client->activities()->create([
            'engagement_id' => $engagement->id,
            'type' => 'deliverable_updated',
            'subject' => $subject,
            'body' => $body,
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);
    }
}
