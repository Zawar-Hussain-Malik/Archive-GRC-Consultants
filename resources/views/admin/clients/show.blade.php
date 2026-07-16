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
            <div class="portal-heading-actions">
                <a class="portal-secondary-button" href="{{ route('admin.clients.engagements.create', $client) }}">Add engagement</a>
                <a class="portal-primary-button" href="{{ route('admin.clients.edit', $client) }}">Edit client</a>
            </div>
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
                    <div><span>Case-study candidate</span><p>{{ $client->case_study_candidate ? 'Yes' : 'No' }}</p></div>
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
                            <strong>{{ $enquiry->focusLabel() ?: $enquiry->reference }}</strong>
                            <span>{{ $enquiry->statusLabel() }} - {{ $enquiry->reference }}</span>
                        </a>
                    @empty
                        <p class="portal-empty">No linked requests yet.</p>
                    @endforelse
                </div>
            </aside>
        </div>

        <section class="portal-panel">
            <div class="portal-panel__heading">
                <div>
                    <h2>Engagements</h2>
                    <p>Progress and service history for this client.</p>
                </div>
                <a href="{{ route('admin.clients.engagements.create', $client) }}">Add engagement</a>
            </div>

            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Focus</th>
                            <th>Status</th>
                            <th>Progress</th>
                            <th>Started</th>
                            <th>Completed</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($client->engagements as $engagement)
                            <tr>
                                <td>
                                    <strong>{{ $engagement->focusLabel() }}</strong>
                                    <small>{{ $engagement->notes ? Str::limit($engagement->notes, 90) : 'No notes recorded' }}</small>
                                </td>
                                <td><span class="status-pill status-pill--{{ $engagement->status }}">{{ $engagement->statusLabel() }}</span></td>
                                <td>
                                    <div class="portal-progress">
                                        <span>{{ $engagement->progress_percentage }}%</span>
                                        <i><b style="width: {{ $engagement->progress_percentage }}%"></b></i>
                                    </div>
                                </td>
                                <td>{{ optional($engagement->started_at)->format('d M Y') ?: 'Not set' }}</td>
                                <td>{{ optional($engagement->completed_at)->format('d M Y') ?: 'Not set' }}</td>
                                <td>{{ $engagement->updated_at->diffForHumans() }}</td>
                                <td><a class="portal-secondary-button" href="{{ route('admin.engagements.edit', $engagement) }}">Edit</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7">No engagements recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
