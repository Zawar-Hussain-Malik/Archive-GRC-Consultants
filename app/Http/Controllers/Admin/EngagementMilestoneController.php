<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEngagementMilestoneRequest;
use App\Models\Engagement;
use App\Models\EngagementMilestone;
use App\Services\PortalNotificationService;
use Illuminate\Http\RedirectResponse;

class EngagementMilestoneController extends Controller
{
    public function store(StoreEngagementMilestoneRequest $request, Engagement $engagement): RedirectResponse
    {
        $this->ensureEditable($engagement);
        $milestone = $engagement->milestones()->create($this->payload($request->validated()));
        $engagement->recalculateProgress();
        $this->recordActivity($engagement, 'Milestone added', $milestone->title.' was added to the delivery plan.');

        return back()->with('success', 'Milestone added.');
    }

    public function update(StoreEngagementMilestoneRequest $request, Engagement $engagement, EngagementMilestone $milestone, PortalNotificationService $notifications): RedirectResponse
    {
        $this->ensureRelated($engagement, $milestone);
        $this->ensureEditable($engagement);
        $previousStatus = $milestone->status;
        $milestone->update($this->payload($request->validated()));
        $engagement->recalculateProgress();
        $this->recordActivity($engagement, 'Milestone updated', $milestone->title.' is now '.$milestone->statusLabel().'.');
        if ($milestone->client_visible && $milestone->status !== $previousStatus) {
            $notifications->notifyClient($engagement->client, 'milestone_status', 'Milestone updated: '.$milestone->title, $milestone->title.' is now '.$milestone->statusLabel().' in '.$engagement->focusLabel().'.', route('portal.engagements.show', $engagement), ['engagement_id' => $engagement->id, 'milestone_id' => $milestone->id]);
        }

        return back()->with('success', 'Milestone updated.');
    }

    public function destroy(Engagement $engagement, EngagementMilestone $milestone): RedirectResponse
    {
        $this->ensureRelated($engagement, $milestone);
        $this->ensureEditable($engagement);
        $title = $milestone->title;
        $milestone->delete();
        $engagement->recalculateProgress();
        $this->recordActivity($engagement, 'Milestone removed', $title.' was removed from the delivery plan.');

        return back()->with('success', 'Milestone removed.');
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

    private function ensureRelated(Engagement $engagement, EngagementMilestone $milestone): void
    {
        abort_unless($milestone->engagement_id === $engagement->id, 404);
    }

    private function recordActivity(Engagement $engagement, string $subject, string $body): void
    {
        $engagement->client->activities()->create([
            'engagement_id' => $engagement->id,
            'type' => 'milestone_updated',
            'subject' => $subject,
            'body' => $body,
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);
    }
}
