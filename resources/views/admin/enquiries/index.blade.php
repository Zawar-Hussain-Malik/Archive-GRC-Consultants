@extends('layouts.admin')

@section('title', 'Requests')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Client intake</p>
                <h1>Requests</h1>
                <p>Review, qualify and move every enquiry through to delivery.</p>
            </div>
            <a class="portal-primary-button" href="{{ route('admin.requests.create') }}">New request</a>
        </div>

        <form class="portal-filters" method="GET">
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, company, service or ID">
            <select name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="priority">
                <option value="">All priorities</option>
                @foreach ($priorities as $priority)
                    <option value="{{ $priority }}" @selected(($filters['priority'] ?? '') === $priority)>{{ ucfirst($priority) }}</option>
                @endforeach
            </select>
            <button class="portal-secondary-button" type="submit">Filter</button>
        </form>

        <section class="portal-panel">
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enquiries as $enquiry)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.requests.show', $enquiry) }}"><strong>{{ $enquiry->company ?: $enquiry->name }}</strong></a>
                                    <small>{{ $enquiry->name }} - {{ $enquiry->reference }}</small>
                                </td>
                                <td>{{ $enquiry->service ?: 'Not specified' }}</td>
                                <td><span class="status-pill status-pill--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span></td>
                                <td><span class="priority-pill priority-pill--{{ $enquiry->priority }}">{{ ucfirst($enquiry->priority) }}</span></td>
                                <td>{{ $enquiry->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No matching requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $enquiries->links() }}
        </section>
    </div>
@endsection
