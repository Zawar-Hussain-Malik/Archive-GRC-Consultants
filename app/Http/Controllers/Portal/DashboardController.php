<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ClientModule;
use App\Models\ComplianceTask;
use App\Models\Engagement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $client = $request->user('client')->client;

        $activeEngagements = Engagement::query()
            ->where('client_id', $client->id)
            ->whereIn('status', ['not_started', 'in_progress', 'on_hold'])
            ->latest('updated_at')
            ->get();

        $allEngagements = Engagement::query()
            ->where('client_id', $client->id)
            ->get();

        $nextActions = $activeEngagements
            ->filter(fn (Engagement $engagement) => filled($engagement->client_next_action))
            ->sortBy('next_action_at')
            ->take(5);
        $clientUser = $request->user('client');

        return view('portal.dashboard', [
            'client' => $client,
            'activeEngagements' => $activeEngagements,
            'completedCount' => $allEngagements->where('status', 'completed')->count(),
            'averageProgress' => (int) round($allEngagements->avg('progress_percentage') ?? 0),
            'nextActions' => $nextActions,
            'openConversations' => $client->conversationThreads()->where('status', '!=', 'resolved')->count(),
            'recentNotifications' => $clientUser->portalNotifications()->limit(5)->get(),
            'complianceOutstanding' => ComplianceTask::visibleTo($clientUser)->outstanding()->count(),
            'complianceOverdue' => ComplianceTask::visibleTo($clientUser)->overdue()->count(),
            'complianceProgrammes' => ClientModule::where('client_id', $client->id)->whereNotIn('access_status', ['blocked', 'requested'])->whereHas('module', fn ($q) => $q->where('code', 'iso27001'))->get(),
        ]);
    }
}
