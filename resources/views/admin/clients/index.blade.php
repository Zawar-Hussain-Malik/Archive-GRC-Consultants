@extends('layouts.admin')

@section('title', 'Clients')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Relationship management</p>
                <h1>Clients</h1>
                <p>Keep company details, standards, ownership and engagement history in one place.</p>
            </div>
            <div class="portal-heading-actions">
                <a class="portal-secondary-button" href="{{ route('admin.clients.export', request()->query()) }}">Export CSV</a>
                <a class="portal-primary-button" href="{{ route('admin.clients.create') }}">Add client</a>
            </div>
        </div>

        <form class="portal-filters" method="GET">
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search companies, contacts or standards">
            <select name="status">
                <option value="">All clients</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <label class="portal-checkbox">
                <input type="checkbox" name="case_study_candidate" value="1" @checked((bool) ($filters['case_study_candidate'] ?? false))>
                <span>Case-study candidates only</span>
            </label>
            <button class="portal-secondary-button" type="submit">Filter</button>
        </form>

        <section class="portal-panel">
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Organisation</th>
                            <th>Industry</th>
                            <th>Standards</th>
                            <th>Owner</th>
                            <th>Case study</th>
                            <th>Status</th>
                            <th>Requests</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($clients as $client)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.clients.show', $client) }}"><strong>{{ $client->company }}</strong></a>
                                    <small>{{ $client->contact_name }} - {{ $client->reference }}</small>
                                </td>
                                <td>{{ $client->industry ?: 'Not specified' }}</td>
                                <td>{{ implode(', ', $client->standards ?? []) ?: 'None' }}</td>
                                <td>{{ $client->owner ?: 'Unassigned' }}</td>
                                <td>{{ $client->case_study_candidate ? 'Candidate' : 'No' }}</td>
                                <td><span class="status-pill status-pill--{{ $client->status }}">{{ $client->statusLabel() }}</span></td>
                                <td>{{ $client->enquiries_count }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.clients.destroy', $client) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="portal-danger-button" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">No matching clients.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $clients->links() }}
        </section>
    </div>
@endsection
