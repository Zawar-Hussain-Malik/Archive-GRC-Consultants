@extends('layouts.admin')
@section('title', 'Audit log')
@section('content')
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Governance</p><h1>Audit log</h1><p>A read-only history of successful administrative changes.</p></div></div>
    @unless($available)
        <div class="flash flash--warning"><strong>Audit storage is not available.</strong> Start the database and run the pending governance migration. Administrative actions will continue without being blocked.</div>
    @endunless
    <section class="portal-panel">
        <form class="portal-filter-row" method="GET"><input name="search" value="{{ request('search') }}" placeholder="Search activity or subject"><select name="action"><option value="">All actions</option>@foreach($actions as $action)<option value="{{ $action }}" @selected(request('action') === $action)>{{ str($action)->replace('_', ' ')->title() }}</option>@endforeach</select><button class="portal-secondary-button" type="submit">Filter</button></form>
        <div class="portal-table-wrap"><table class="portal-table"><thead><tr><th>Time</th><th>Person</th><th>Action</th><th>Subject</th><th>Context</th></tr></thead><tbody>
            @forelse($logs as $log)<tr><td>{{ $log->created_at->format('j M Y, H:i') }}</td><td>{{ $log->user?->name ?? 'System' }}</td><td><strong>{{ str($log->action)->replace('_', ' ')->title() }}</strong><br><small>{{ $log->method }}</small></td><td>{{ $log->subject_label ?: 'General' }}</td><td>{{ $log->description }}<br><small>{{ $log->ip_address ?: 'IP unavailable' }}</small></td></tr>@empty<tr><td colspan="5">No matching audit events.</td></tr>@endforelse
        </tbody></table></div>{{ $logs->links() }}
    </section>
</div>
@endsection
