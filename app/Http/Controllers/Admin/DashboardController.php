<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientActivity;
use App\Models\ConversationThread;
use App\Models\Engagement;
use App\Models\Enquiry;
use App\Models\Page;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $now = now();
        $openStatuses = ['completed', 'closed'];

        $metrics = [
            'totalOpen' => Enquiry::open()->count(),
            'newThisWeek' => Enquiry::where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'urgent' => Enquiry::open()->where('priority', 'urgent')->count(),
            'activeClients' => Client::where('status', 'active')->count(),
            'newClientsThisMonth' => Client::where('created_at', '>=', $now->copy()->startOfMonth())->count(),
            'activeEngagements' => Engagement::whereIn('status', ['not_started', 'in_progress', 'on_hold'])->count(),
            'averageEngagementProgress' => (int) round(Engagement::whereIn('status', ['not_started', 'in_progress', 'on_hold'])->avg('progress_percentage') ?? 0),
            'clientReviewsDue' => Client::whereNotNull('next_review_at')->where('next_review_at', '<=', $now->copy()->addDays(14))->count(),
            'openConversations' => ConversationThread::where('status', '!=', 'resolved')->count(),
            'publishedPages' => Page::published()->count(),
            'draftPages' => Page::where('status', 'draft')->count(),
        ];

        $statusBreakdown = Enquiry::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->orderByDesc('aggregate')
            ->pluck('aggregate', 'status');

        $recentRequests = Enquiry::with('client')
            ->latest()
            ->limit(6)
            ->get();

        $dueFollowUps = Enquiry::whereNotIn('status', $openStatuses)
            ->whereNotNull('next_action_at')
            ->where('next_action_at', '<=', $now)
            ->orderBy('next_action_at')
            ->limit(6)
            ->get();

        $recentlyEditedPages = Page::latest('updated_at')->limit(4)->get();

        $clientsReviewDue = Client::whereNotNull('next_review_at')
            ->where('next_review_at', '<=', $now->copy()->addDays(14))
            ->orderBy('next_review_at')
            ->limit(5)
            ->get();

        $recentClientActivities = ClientActivity::with('client')
            ->latest('occurred_at')
            ->limit(5)
            ->get();

        $recentConversations = ConversationThread::with(['client', 'engagement'])
            ->latest('last_message_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'metrics',
            'statusBreakdown',
            'recentRequests',
            'dueFollowUps',
            'recentlyEditedPages',
            'clientsReviewDue',
            'recentClientActivities',
            'recentConversations',
        ));
    }
}
