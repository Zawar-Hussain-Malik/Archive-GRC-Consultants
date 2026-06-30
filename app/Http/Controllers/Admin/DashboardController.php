<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Enquiry;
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

        return view('admin.dashboard', compact('metrics', 'statusBreakdown', 'recentRequests', 'dueFollowUps'));
    }
}
