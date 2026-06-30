@extends('layouts.admin')

@section('title', $client->company)

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>{{ $client->company }}</h1>
                <p>{{ $client->industry ?: 'Industry not specified' }} - {{ $client->location ?: 'Location not specified' }}</p>
            </div>
            <a class="portal-primary-button" href="{{ route('admin.clients.edit', $client) }}">Edit client</a>
        </div>

        <div class="portal-two-column">
            <section class="portal-panel">
                <div class="portal-panel__heading">
                    <div>
                        <h2>Account</h2>
                        <p>{{ $client->statusLabel() }} managed by {{ $client->owner ?: 'Unassigned' }}</p>
                    </div>
                    <span class="status-pill status-pill--{{ $client->status }}">{{ $client->statusLabel() }}</span>
                </div>

                <div class="portal-info-grid">
                    <div><span>Primary contact</span><p>{{ $client->contact_name }}</p></div>
                    <div><span>Email</span><a href="mailto:{{ $client->email }}">{{ $client->email }}</a></div>
                    <div><span>Phone</span><p>{{ $client->phone ?: 'Not recorded' }}</p></div>
                    <div><span>Website</span><p>{{ $client->website ?: 'Not recorded' }}</p></div>
                    <div><span>Source</span><p>{{ $client->source ?: 'Not recorded' }}</p></div>
                    <div><span>Next review</span><p>{{ optional($client->next_review_at)->format('d M Y') ?: 'Not set' }}</p></div>
                </div>

                <div class="portal-message-box">
                    <h3>Standards and services</h3>
                    <p>{{ implode(', ', $client->standards ?? []) ?: 'No standards recorded.' }}</p>
                </div>

                <div class="portal-message-box">
                    <h3>Internal notes</h3>
                    <p>{{ $client->notes ?: 'No internal notes yet.' }}</p>
                </div>
            </section>

            <aside class="portal-panel">
                <div class="portal-panel__heading">
                    <div>
                        <h2>Related requests</h2>
                        <p>{{ $client->enquiries->count() }} linked records</p>
                    </div>
                </div>
                <div class="portal-list">
                    @forelse ($client->enquiries as $enquiry)
                        <a href="{{ route('admin.requests.show', $enquiry) }}">
                            <strong>{{ $enquiry->service ?: $enquiry->reference }}</strong>
                            <span>{{ $enquiry->statusLabel() }} - {{ $enquiry->reference }}</span>
                        </a>
                    @empty
                        <p class="portal-empty">No linked requests yet.</p>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>
@endsection
