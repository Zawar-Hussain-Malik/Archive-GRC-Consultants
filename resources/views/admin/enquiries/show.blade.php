@extends('layouts.admin')

@section('title', $enquiry->reference)

@section('content')
    <div class="portal-page portal-detail-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $enquiry->reference }}</p>
                <h1>{{ $enquiry->name }}</h1>
                <p>{{ $enquiry->company ?: 'No company recorded' }}</p>
            </div>
            <a class="portal-secondary-button" href="{{ route('admin.requests.index') }}">Back to requests</a>
        </div>

        <div class="portal-two-column">
            <section class="portal-panel">
                <div class="portal-panel__heading">
                    <div>
                        <h2>Request details</h2>
                        <p>{{ $enquiry->service ?: 'Service not specified' }}</p>
                    </div>
                    <span class="priority-pill priority-pill--{{ $enquiry->priority }}">{{ ucfirst($enquiry->priority) }}</span>
                </div>

                <form method="POST" action="{{ route('admin.requests.update', $enquiry) }}" class="portal-form">
                    @csrf
                    @method('PATCH')
                    <div class="portal-form-grid">
                        <label>
                            <span>Status</span>
                            <select name="status">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected($enquiry->status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Priority</span>
                            <select name="priority">
                                @foreach ($priorities as $priority)
                                    <option value="{{ $priority }}" @selected($enquiry->priority === $priority)>{{ ucfirst($priority) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Assigned to</span>
                            <input name="assignee" value="{{ old('assignee', $enquiry->assignee) }}">
                        </label>
                        <label>
                            <span>Linked client</span>
                            <select name="client_id">
                                <option value="">No linked client</option>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}" @selected($enquiry->client_id === $client->id)>{{ $client->company }} ({{ $client->reference }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>Next action</span>
                            <input type="date" name="next_action_at" value="{{ old('next_action_at', optional($enquiry->next_action_at)->format('Y-m-d')) }}">
                        </label>
                        <label>
                            <span>Last contact</span>
                            <input type="date" name="last_contact_at" value="{{ old('last_contact_at', optional($enquiry->last_contact_at)->format('Y-m-d')) }}">
                        </label>
                        <label class="is-wide">
                            <span>Tags</span>
                            <input name="tags" value="{{ old('tags', implode(', ', $enquiry->tags ?? [])) }}">
                        </label>
                    </div>
                    <div class="portal-form-actions">
                        <button class="portal-primary-button" type="submit">Save request</button>
                    </div>
                </form>

                <div class="portal-info-grid">
                    <div><span>Email</span><a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></div>
                    <div><span>Phone</span><p>{{ $enquiry->phone ?: 'Not recorded' }}</p></div>
                    <div><span>Source</span><p>{{ $enquiry->source ?: 'Not recorded' }}</p></div>
                    <div><span>Received</span><p>{{ $enquiry->created_at->format('d M Y, g:ia') }}</p></div>
                </div>

                <div class="portal-message-box">
                    <h3>Enquiry message</h3>
                    <p>{{ $enquiry->message }}</p>
                </div>

                @unless ($enquiry->client_id)
                    <form method="POST" action="{{ route('admin.requests.convert', $enquiry) }}">
                        @csrf
                        <button class="portal-secondary-button" type="submit">Convert to client</button>
                    </form>
                @endunless
            </section>

            <aside class="portal-panel">
                <div class="portal-panel__heading">
                    <div>
                        <h2>Activity</h2>
                        <p>{{ $enquiry->activities->count() }} updates</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.requests.activity', $enquiry) }}" class="portal-note-form">
                    @csrf
                    <select name="type">
                        <option value="note">Note</option>
                        <option value="email">Email</option>
                        <option value="call">Call</option>
                    </select>
                    <textarea name="body" rows="4" placeholder="Add an update..." required></textarea>
                    <button class="portal-primary-button" type="submit">Add update</button>
                </form>
                <div class="portal-timeline">
                    @foreach ($enquiry->activities as $activity)
                        <article>
                            <span>{{ ucfirst(str_replace('_', ' ', $activity->type)) }}</span>
                            <p>{{ $activity->body }}</p>
                            <small>{{ $activity->author }} - {{ $activity->created_at->diffForHumans() }}</small>
                        </article>
                    @endforeach
                </div>
            </aside>
        </div>
    </div>
@endsection
