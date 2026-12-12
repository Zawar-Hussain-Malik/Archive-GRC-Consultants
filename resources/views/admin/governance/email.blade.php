@extends('layouts.admin')

@section('title', 'Email delivery')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Governance</p>
                <h1>Email delivery</h1>
                <p>Delivery evidence for client portal invitations and updates. Current transport: {{ $transportLabel }}.</p>
            </div>
        </div>

        @unless($available)
            <div class="flash flash--warning">
                <strong>Email delivery storage is not available.</strong>
                Start the database and run the pending governance migration.
            </div>
        @endunless

        @unless($deliveryConfigured)
            <div class="flash flash--warning">
                <strong>SMTP delivery is not configured.</strong>
                Messages marked “Logged” were captured locally and were not sent to the recipient.
            </div>
        @endunless

        <section class="portal-metrics">
            <article class="portal-metric"><span>Sent</span><strong>{{ $metrics['sent'] }}</strong><small>Handed to a delivery transport</small></article>
            <article class="portal-metric"><span>Logged</span><strong>{{ $metrics['logged'] }}</strong><small>Captured locally, not delivered</small></article>
            <article class="portal-metric"><span>Failed</span><strong>{{ $metrics['failed'] }}</strong><small>Require follow-up</small></article>
            <article class="portal-metric"><span>Last sent</span><strong>{{ $metrics['last_sent'] ? \Illuminate\Support\Carbon::parse($metrics['last_sent'])->format('j M') : '—' }}</strong><small>{{ $metrics['last_sent'] ? \Illuminate\Support\Carbon::parse($metrics['last_sent'])->diffForHumans() : 'No delivery yet' }}</small></article>
        </section>

        <section class="portal-panel">
            <form class="portal-filter-row" method="GET">
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="sent" @selected(request('status') === 'sent')>Sent</option>
                    <option value="logged" @selected(request('status') === 'logged')>Logged locally</option>
                    <option value="failed" @selected(request('status') === 'failed')>Failed</option>
                </select>
                <button class="portal-secondary-button">Filter</button>
            </form>

            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead><tr><th>Time</th><th>Recipient</th><th>Notification</th><th>Status</th><th>Detail</th></tr></thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('j M Y, H:i') }}</td>
                                <td>{{ $log->recipient }}</td>
                                <td>{{ class_basename($log->notification_class) }}</td>
                                <td><span class="status-pill status-pill--{{ $log->status }}">{{ ucfirst($log->status) }}</span></td>
                                <td>{{ $log->error ?: ($log->subject ?: ($log->status === 'logged' ? 'Captured by local mail log' : 'Accepted by mail transport')) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No email delivery records.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        </section>
    </div>
@endsection
