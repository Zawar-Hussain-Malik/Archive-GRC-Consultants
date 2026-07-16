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
            <div class="portal-heading-actions">
                <a class="portal-secondary-button" href="{{ route('admin.requests.export', request()->query()) }}">Export CSV</a>
                <a class="portal-primary-button" href="{{ route('admin.requests.create') }}">New request</a>
            </div>
        </div>

        <form class="portal-filters" method="GET">
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, company, service or ID">
            <select name="framework">
                <option value="">All frameworks</option>
                @foreach ($frameworkOptions as $framework)
                    <option value="{{ $framework }}" @selected(($filters['framework'] ?? '') === $framework)>{{ $framework }}</option>
                @endforeach
            </select>
            <select name="service">
                <option value="">All services</option>
                @foreach ($serviceOptions as $service)
                    <option value="{{ $service }}" @selected(($filters['service'] ?? '') === $service)>{{ $service }}</option>
                @endforeach
            </select>
            <select name="company_size">
                <option value="">All company sizes</option>
                @foreach ($companySizeOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['company_size'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="current_compliance_state">
                <option value="">All compliance states</option>
                @foreach ($complianceStateOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['current_compliance_state'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="need_driver">
                <option value="">All drivers</option>
                @foreach ($needDriverOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['need_driver'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="source">
                <option value="">All sources</option>
                @foreach ($sourceOptions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['source'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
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
                            <th>Framework</th>
                            <th>Service</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Received</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enquiries as $enquiry)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.requests.show', $enquiry) }}"><strong>{{ $enquiry->company ?: $enquiry->name }}</strong></a>
                                    <small>{{ $enquiry->name }} - {{ $enquiry->reference }}</small>
                                </td>
                                <td>{{ $enquiry->framework ?: 'Not specified' }}</td>
                                <td>{{ $enquiry->service ?: 'Not specified' }}</td>
                                <td><span class="source-pill source-pill--{{ $enquiry->sourceBadgeKey() }}">{{ $enquiry->sourceLabel() }}</span></td>
                                <td><span class="status-pill status-pill--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span></td>
                                <td><span class="priority-pill priority-pill--{{ $enquiry->priority }}">{{ ucfirst($enquiry->priority) }}</span></td>
                                <td>{{ $enquiry->created_at->diffForHumans() }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.requests.destroy', $enquiry) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="portal-danger-button" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8">No matching requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $enquiries->links() }}
        </section>
    </div>
@endsection
