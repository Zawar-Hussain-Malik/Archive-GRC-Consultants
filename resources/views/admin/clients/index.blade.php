@extends('layouts.admin')

@section('title', 'Clients')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Client portfolio</p>
                <h1>Clients</h1>
                <p>See every organisation, service relationship, review date and account owner in one place.</p>
            </div>
            <div class="portal-heading-actions">
                <a class="portal-secondary-button" href="{{ route('admin.clients.export', request()->query()) }}">Export CSV</a>
                <a class="portal-primary-button" href="{{ route('admin.clients.create') }}">Add client</a>
            </div>
        </div>

        <section class="portal-metrics" aria-label="Client portfolio summary">
            <article class="portal-metric"><span>Total clients</span><strong>{{ $metrics['total'] }}</strong><small>All client accounts</small></article>
            <article class="portal-metric"><span>Active clients</span><strong>{{ $metrics['active'] }}</strong><small>Current relationships</small></article>
            <article class="portal-metric"><span>Open services</span><strong>{{ $metrics['activeEngagements'] }}</strong><small>Planned, active or on hold</small></article>
            <article class="portal-metric"><span>Reviews due</span><strong>{{ $metrics['reviewsDue'] }}</strong><small>Due in the next 14 days</small></article>
        </section>

        <section class="portal-panel client-filter-panel">
            <div class="portal-panel__heading"><div><h2>Find a client</h2><p>Filter by relationship, standard, service or review timing.</p></div><a href="{{ route('admin.clients.index') }}">Clear filters</a></div>
            <form class="portal-filters client-filter-grid" method="GET">
                <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Company, contact, location or reference">
                <select name="status"><option value="">All statuses</option>@foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
                <select name="owner"><option value="">All owners</option>@foreach ($owners as $owner)<option value="{{ $owner }}" @selected(($filters['owner'] ?? '') === $owner)>{{ $owner }}</option>@endforeach</select>
                <select name="standard"><option value="">All standards</option>@foreach ($standards as $standard)<option value="{{ $standard }}" @selected(($filters['standard'] ?? '') === $standard)>{{ $standard }}</option>@endforeach</select>
                <select name="service"><option value="">All services</option>@foreach ($services as $service)<option value="{{ $service }}" @selected(($filters['service'] ?? '') === $service)>{{ $service }}</option>@endforeach</select>
                <select name="review"><option value="">Any review date</option><option value="overdue" @selected(($filters['review'] ?? '') === 'overdue')>Overdue</option><option value="upcoming" @selected(($filters['review'] ?? '') === 'upcoming')>Next 30 days</option><option value="unscheduled" @selected(($filters['review'] ?? '') === 'unscheduled')>Not scheduled</option></select>
                <label class="portal-checkbox"><input type="checkbox" name="case_study_candidate" value="1" @checked((bool) ($filters['case_study_candidate'] ?? false))><span>Case-study candidates</span></label>
                <button class="portal-primary-button" type="submit">Apply filters</button>
            </form>
        </section>

        <section class="portal-panel">
            <div class="portal-panel__heading"><div><h2>Client directory</h2><p>{{ $clients->total() }} matching {{ Str::plural('organisation', $clients->total()) }}</p></div></div>
            <div class="portal-table-wrap">
                <table class="portal-table client-directory-table">
                    <thead><tr><th>Organisation</th><th>Relationship</th><th>Service portfolio</th><th>Standards</th><th>Next review</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($clients as $client)
                            <tr>
                                <td><a href="{{ route('admin.clients.show', $client) }}"><strong>{{ $client->company }}</strong></a><small>{{ $client->contact_name }} · {{ $client->reference }}</small><small>{{ $client->industry ?: 'Industry not specified' }} · {{ $client->location ?: 'Location not specified' }}</small></td>
                                <td><strong>{{ $client->owner ?: 'Unassigned' }}</strong><small>{{ $client->accountTierLabel() }} account</small></td>
                                <td><strong>{{ $client->active_engagements_count }} open / {{ $client->engagements_count }} total</strong><div class="portal-progress portal-progress--compact"><span>{{ (int) round($client->engagement_progress_avg ?? 0) }}% average progress</span><i><b style="width: {{ (int) round($client->engagement_progress_avg ?? 0) }}%"></b></i></div></td>
                                <td><div class="portal-chip-list">@forelse ($client->standards ?? [] as $standard)<span>{{ $standard }}</span>@empty<span>None recorded</span>@endforelse</div></td>
                                <td @class(['is-overdue' => $client->next_review_at?->isPast()])><strong>{{ $client->next_review_at?->format('d M Y') ?: 'Not scheduled' }}</strong><small>{{ $client->next_review_at?->diffForHumans() }}</small></td>
                                <td><span class="status-pill status-pill--{{ $client->status }}">{{ $client->statusLabel() }}</span></td>
                                <td><a class="portal-secondary-button" href="{{ route('admin.clients.show', $client) }}">Open profile</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><div class="portal-empty-state"><strong>No matching clients.</strong><span>Clear the filters or add a new client account.</span></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $clients->links() }}
        </section>
    </div>
@endsection
