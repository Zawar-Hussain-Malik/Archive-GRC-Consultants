<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ConversationThread;
use App\Models\DocumentVersion;
use App\Models\Engagement;
use App\Models\EngagementMilestone;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(): View
    {
        $activeStatuses = ['not_started', 'in_progress', 'on_hold'];
        $activeEngagements = Engagement::whereIn('status', $activeStatuses);
        $metrics = [
            'clients' => Client::count(),
            'active_clients' => Client::where('status', 'active')->count(),
            'active_engagements' => (clone $activeEngagements)->count(),
            'average_progress' => (int) round((clone $activeEngagements)->avg('progress_percentage') ?? 0),
            'overdue_milestones' => EngagementMilestone::where('status', '!=', 'completed')->where('due_at', '<', today())->count(),
            'open_conversations' => ConversationThread::where('status', '!=', 'resolved')->count(),
        ];

        $statusBreakdown = Engagement::selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $documentHealth = DocumentVersion::selectRaw('scan_status, count(*) as aggregate')->groupBy('scan_status')->pluck('aggregate', 'scan_status');
        $overdueMilestones = EngagementMilestone::with('engagement.client')
            ->where('status', '!=', 'completed')->where('due_at', '<', today())->orderBy('due_at')->limit(12)->get();

        $months = collect(range(5, 0))->map(fn (int $offset) => now()->subMonths($offset)->format('Y-m'));
        $completedByMonth = Engagement::whereNotNull('completed_at')->where('completed_at', '>=', now()->subMonths(6)->startOfMonth())->get()
            ->groupBy(fn (Engagement $engagement) => $engagement->completed_at->format('Y-m'))->map->count();
        $completionTrend = $months->map(fn (string $month) => [
            'label' => now()->createFromFormat('Y-m', $month)->format('M'),
            'count' => (int) ($completedByMonth[$month] ?? 0),
        ]);

        return view('admin.reports.index', compact('metrics', 'statusBreakdown', 'documentHealth', 'overdueMilestones', 'completionTrend'));
    }
}
