@extends('layouts.admin')

@section('title', 'Services')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Unified website catalogue</p>
                <h1>Services</h1>
                <p>One service record feeds the homepage, navigation, service pages and framework relationships.</p>
            </div>
            <a class="portal-primary-button" href="{{ route('admin.services.create') }}">Add service</a>
        </div>

        <section class="portal-metrics portal-metrics--compact">
            <article class="portal-metric"><span>Total services</span><strong>{{ $counts['total'] }}</strong><small>Canonical records</small></article>
            <article class="portal-metric"><span>Published</span><strong>{{ $counts['published'] }}</strong><small>Visible across the website</small></article>
        </section>

        <section class="portal-panel">
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead><tr><th>Service</th><th>Path</th><th>Frameworks</th><th>Order</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td><a href="{{ route('admin.services.edit', $service) }}"><strong>{{ $service->title }}</strong></a><small>{{ $service->short_title }}</small></td>
                                <td>{{ $service->publicPath() }}</td>
                                <td>{{ $service->frameworks_count }}</td>
                                <td>{{ $service->order }}</td>
                                <td><span class="status-pill status-pill--{{ $service->is_published ? 'published' : 'draft' }}">{{ $service->is_published ? 'Published' : 'Draft' }}</span></td>
                                <td class="portal-table__actions">
                                    <a class="portal-secondary-button" href="{{ route('admin.services.edit', $service) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" onsubmit="return confirm('Delete this service from every website surface?')">
                                        @csrf @method('DELETE')
                                        <button class="portal-danger-button" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
