<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEngagementRequest;
use App\Http\Requests\UpdateEngagementRequest;
use App\Models\Client;
use App\Models\Engagement;
use App\Models\EngagementDeliverable;
use App\Models\EngagementMilestone;
use App\Models\Enquiry;
use App\Services\PortalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EngagementController extends Controller
{
    public function create(Client $client): View
    {
        return view('admin.engagements.create', [
            'client' => $client,
            'engagement' => new Engagement(['status' => 'not_started', 'current_stage' => 'discovery', 'progress_percentage' => 0]),
            'statuses' => Engagement::STATUS_LABELS,
            'stages' => Engagement::STAGE_LABELS,
            'frameworkOptions' => Enquiry::frameworkOptions(),
            'serviceOptions' => Enquiry::serviceOptions(),
        ]);
    }

    public function show(Engagement $engagement): View
    {
        $engagement->load([
            'client',
            'milestones',
            'deliverables.versions.uploadedByAdmin',
            'deliverables.versions.accessLogs.clientUser',
            'deliverables.versions.accessLogs.adminUser',
            'activities' => fn ($query) => $query->latest('occurred_at')->limit(20),
        ]);

        return view('admin.engagements.show', [
            'client' => $engagement->client,
            'engagement' => $engagement,
            'milestoneStatuses' => EngagementMilestone::STATUS_LABELS,
            'deliverableStatuses' => EngagementDeliverable::STATUS_LABELS,
            'deliverableCategories' => EngagementDeliverable::CATEGORY_LABELS,
        ]);
    }

    public function store(StoreEngagementRequest $request, Client $client): RedirectResponse
    {
        $engagement = $client->engagements()->create($request->validated());

        $client->activities()->create([
            'engagement_id' => $engagement->id,
            'type' => 'engagement_created',
            'subject' => 'Engagement created',
            'body' => $engagement->focusLabel().' was added with status '.$engagement->statusLabel().'.',
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('success', 'Engagement created.');
    }

    public function edit(Engagement $engagement): View|RedirectResponse
    {
        if ($engagement->isLocked()) {
            return redirect()->route('admin.engagements.show', $engagement)
                ->withErrors(['engagement' => 'This completed engagement is read-only. Reopen it before editing.']);
        }

        $engagement->load('client');

        return view('admin.engagements.edit', [
            'client' => $engagement->client,
            'engagement' => $engagement,
            'statuses' => Engagement::STATUS_LABELS,
            'stages' => Engagement::STAGE_LABELS,
            'frameworkOptions' => Enquiry::frameworkOptions([$engagement->framework]),
            'serviceOptions' => Enquiry::serviceOptions([$engagement->service]),
        ]);
    }

    public function update(UpdateEngagementRequest $request, Engagement $engagement, PortalNotificationService $notifications): RedirectResponse
    {
        abort_if($engagement->isLocked(), 423, 'Completed engagements must be reopened before editing.');

        $before = $engagement->only(['status', 'current_stage', 'progress_percentage', 'client_summary', 'client_next_action']);
        $engagement->update($request->validated());

        $engagement->client->activities()->create([
            'engagement_id' => $engagement->id,
            'type' => 'engagement_updated',
            'subject' => 'Engagement updated',
            'body' => $engagement->focusLabel().' is '.$engagement->statusLabel().' at '.$engagement->progress_percentage.'% complete.',
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);

        if ($engagement->wasChanged(['status', 'current_stage', 'progress_percentage', 'client_summary', 'client_next_action'])) {
            $notifications->notifyClient(
                $engagement->client,
                'engagement_updated',
                'Service updated: '.$engagement->focusLabel(),
                $engagement->client_summary ?: 'Progress is now '.$engagement->progress_percentage.'% at '.$engagement->stageLabel().'.',
                route('portal.engagements.show', $engagement),
                ['engagement_id' => $engagement->id, 'before' => $before],
            );
        }

        return redirect()
            ->route('admin.clients.show', $engagement->client)
            ->with('success', 'Engagement updated.');
    }

    public function close(Engagement $engagement, PortalNotificationService $notifications): RedirectResponse
    {
        abort_if($engagement->isLocked(), 422, 'This engagement is already completed.');

        $engagement->update([
            'status' => 'completed',
            'current_stage' => 'completed',
            'progress_percentage' => 100,
            'completed_at' => now(),
            'closed_at' => now(),
        ]);
        $this->recordStateActivity($engagement, 'engagement_closed', 'Engagement completed', $engagement->focusLabel().' was completed and locked against accidental editing.');
        $notifications->notifyClient($engagement->client, 'engagement_completed', 'Service completed: '.$engagement->focusLabel(), $engagement->client_summary ?: 'This service has been marked complete.', route('portal.engagements.show', $engagement), ['engagement_id' => $engagement->id]);

        return redirect()->route('admin.engagements.show', $engagement)->with('success', 'Engagement completed and locked.');
    }

    public function reopen(Engagement $engagement, PortalNotificationService $notifications): RedirectResponse
    {
        abort_unless($engagement->isLocked(), 422, 'Only completed engagements can be reopened.');

        $engagement->update([
            'status' => 'in_progress',
            'current_stage' => 'review',
            'completed_at' => null,
            'closed_at' => null,
        ]);
        $engagement->recalculateProgress();
        $this->recordStateActivity($engagement, 'engagement_reopened', 'Engagement reopened', $engagement->focusLabel().' was deliberately reopened for further delivery work.');
        $notifications->notifyClient($engagement->client, 'engagement_reopened', 'Service reopened: '.$engagement->focusLabel(), 'This service has returned to active delivery.', route('portal.engagements.show', $engagement), ['engagement_id' => $engagement->id]);

        return redirect()->route('admin.engagements.show', $engagement)->with('success', 'Engagement reopened for editing.');
    }

    private function recordStateActivity(Engagement $engagement, string $type, string $subject, string $body): void
    {
        $engagement->client->activities()->create([
            'engagement_id' => $engagement->id,
            'type' => $type,
            'subject' => $subject,
            'body' => $body,
            'author' => auth()->user()->name,
            'occurred_at' => now(),
        ]);
    }
}
