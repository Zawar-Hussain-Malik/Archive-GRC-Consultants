@extends('layouts.admin')

@section('title', 'Portfolio reports')

@section('content')
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Phase 7 reporting</p><h1>Portfolio intelligence</h1><p>Delivery health, workload risk and completion performance across every client.</p></div></div>
    <section class="portal-metrics" aria-label="Portfolio metrics">
        <article class="portal-metric"><span>Total clients</span><strong>{{ $metrics['clients'] }}</strong><small>{{ $metrics['active_clients'] }} active</small></article>
        <article class="portal-metric"><span>Active services</span><strong>{{ $metrics['active_engagements'] }}</strong><small>{{ $metrics['average_progress'] }}% average progress</small></article>
        <article class="portal-metric"><span>Overdue milestones</span><strong>{{ $metrics['overdue_milestones'] }}</strong><small>Require delivery attention</small></article>
        <article class="portal-metric"><span>Open conversations</span><strong>{{ $metrics['open_conversations'] }}</strong><small>Awaiting resolution</small></article>
    </section>
    <div class="portal-dashboard-grid">
        <section class="portal-panel">
            <div class="portal-panel__heading"><div><h2>Service status</h2><p>Engagement distribution</p></div></div>
            <div class="portal-list">
                @foreach (\App\Models\Engagement::STATUS_LABELS as $status => $label)
                    <div><strong>{{ $label }}</strong><span>{{ (int) ($statusBreakdown[$status] ?? 0) }} services</span></div>
                @endforeach
            </div>
        </section>
        <section class="portal-panel">
            <div class="portal-panel__heading"><div><h2>Six-month completions</h2><p>Completed services by month</p></div></div>
            <div class="client-dashboard-numbers">
                @foreach ($completionTrend as $month)<article><span>{{ $month['label'] }}</span><strong>{{ $month['count'] }}</strong></article>@endforeach
            </div>
        </section>
    </div>
    <section class="portal-panel">
        <div class="portal-panel__heading"><div><h2>Overdue milestones</h2><p>Oldest commitments first</p></div></div>
        <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Client</th><th>Service</th><th>Milestone</th><th>Due</th><th>Status</th></tr></thead><tbody>
            @forelse ($overdueMilestones as $milestone)
                <tr><td>{{ $milestone->engagement->client->company }}</td><td><a href="{{ route('admin.engagements.show', $milestone->engagement) }}">{{ $milestone->engagement->focusLabel() }}</a></td><td>{{ $milestone->title }}</td><td>{{ $milestone->due_at->format('j M Y') }}</td><td>{{ $milestone->statusLabel() }}</td></tr>
            @empty<tr><td colspan="5">No overdue milestones.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="portal-panel"><div class="portal-panel__heading"><div><h2>Document security health</h2><p>Malware scanning outcomes for uploaded records</p></div></div><div class="client-dashboard-numbers">@forelse($documentHealth as $status => $count)<article><span>{{ \App\Models\DocumentVersion::SCAN_LABELS[$status] ?? ucfirst($status) }}</span><strong>{{ $count }}</strong></article>@empty<p class="portal-empty">No document versions uploaded.</p>@endforelse</div></section>
</div>
@endsection
