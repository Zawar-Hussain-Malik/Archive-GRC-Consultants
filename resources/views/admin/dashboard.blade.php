@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ now()->format('l, j F') }}</p>
                <h1>Good morning, {{ strtok(auth()->user()->name, ' ') }}</h1>
                <p>A clear view of client activity, incoming work and website content.</p>
            </div>
            <a class="portal-primary-button" href="{{ route('admin.requests.create') }}">New request</a>
        </div>

        <section class="portal-metrics" aria-label="Business overview">
            <article class="portal-metric">
                <span>Open requests</span>
                <strong>{{ $metrics['totalOpen'] }}</strong>
                <small>{{ $metrics['newThisWeek'] }} new this week</small>
            </article>
            <article class="portal-metric">
                <span>Urgent attention</span>
                <strong>{{ $metrics['urgent'] }}</strong>
                <small>Priority enquiries</small>
            </article>
            <article class="portal-metric">
                <span>Active clients</span>
                <strong>{{ $metrics['activeClients'] }}</strong>
                <small>{{ $metrics['newClientsThisMonth'] }} new this month</small>
            </article>
            <article class="portal-metric">
                <span>Follow-ups due</span>
                <strong>{{ $dueFollowUps->count() }}</strong>
                <small>Open actions</small>
            </article>
        </section>

        <section class="portal-panel">
            <div class="portal-panel__heading">
                <div><h2>Client delivery</h2><p>Current service workload and relationship attention</p></div>
                <a href="{{ route('admin.clients.index') }}">Open client portfolio</a>
            </div>
            <div class="client-dashboard-summary">
                <div class="client-dashboard-numbers">
                    <article><span>Open services</span><strong>{{ $metrics['activeEngagements'] }}</strong></article>
                    <article><span>Average progress</span><strong>{{ $metrics['averageEngagementProgress'] }}%</strong></article>
                    <article><span>Reviews due</span><strong>{{ $metrics['clientReviewsDue'] }}</strong></article>
                    <article><span>Open conversations</span><strong>{{ $metrics['openConversations'] }}</strong></article>
                </div>
                <div class="portal-list">
                    @forelse ($clientsReviewDue as $client)
                        <a href="{{ route('admin.clients.show', $client) }}"><strong>{{ $client->company }}</strong><span>Review {{ $client->next_review_at->diffForHumans() }} · {{ $client->owner ?: 'Unassigned' }}</span></a>
                    @empty
                        <p class="portal-empty">No client reviews are due in the next 14 days.</p>
                    @endforelse
                </div>
                <div class="portal-list">
                    @forelse ($recentClientActivities as $activity)
                        <a href="{{ route('admin.clients.show', $activity->client) }}#activity"><strong>{{ $activity->client->company }}</strong><span>{{ $activity->subject }} · {{ $activity->occurred_at->diffForHumans() }}</span></a>
                    @empty
                        <p class="portal-empty">Client activity will appear here as profiles are updated.</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="portal-panel">
            <div class="portal-panel__heading"><div><h2>Client conversations</h2><p>Latest queries and replies from client portals</p></div><a href="{{ route('admin.conversations.index') }}">Open conversation inbox</a></div>
            <div class="portal-list">@forelse($recentConversations as $thread)<a href="{{ route('admin.conversations.show', $thread) }}"><strong>{{ $thread->subject }}</strong><span>{{ $thread->client->company }} · {{ $thread->statusLabel() }} · {{ $thread->last_message_at?->diffForHumans() }}</span></a>@empty<p class="portal-empty">No client conversations yet.</p>@endforelse</div>
        </section>

        @if(auth()->user()->isAdmin())
        <section class="portal-panel">
            <div class="portal-panel__heading">
                <div><h2>Website content</h2><p>Quick access to public pages and shared site copy</p></div>
                <a href="{{ route('admin.pages.index') }}">Manage all pages</a>
            </div>
            <div class="portal-dashboard-grid">
                <div class="portal-list">
                    @foreach ($recentlyEditedPages as $page)
                        <a href="{{ route('admin.pages.edit', $page) }}">
                            <strong>{{ $page->title }}</strong>
                            <span>{{ count($page->sections ?? []) }} sections · {{ ucfirst($page->status) }} · edited {{ $page->updated_at->diffForHumans() }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="portal-list">
                    <a href="{{ route('admin.pages.index') }}"><strong>{{ $metrics['publishedPages'] }} published pages</strong><span>{{ $metrics['draftPages'] }} drafts waiting</span></a>
                    <a href="{{ route('admin.site-settings.edit') }}"><strong>Global website settings</strong><span>Edit the brand, navigation, contact details and footer</span></a>
                </div>
            </div>
        </section>
        @endif

        <div class="portal-dashboard-grid">
            <section class="portal-panel portal-panel--wide">
                <div class="portal-panel__heading">
                    <div>
                        <h2>Request pipeline</h2>
                        <p>Current workload across every stage</p>
                    </div>
                    <a href="{{ route('admin.requests.index') }}">View all</a>
                </div>
                <div class="portal-pipeline">
                    @php $max = max($statusBreakdown->max() ?: 1, 1); @endphp
                    @foreach (\App\Models\Enquiry::STATUS_LABELS as $status => $label)
                        @php $count = (int) ($statusBreakdown[$status] ?? 0); @endphp
                        <div class="portal-pipeline__row">
                            <span>{{ $label }}</span>
                            <div class="portal-pipeline__track">
                                <i style="width: {{ $count ? max(($count / $max) * 100, 12) : 0 }}%"></i>
                            </div>
                            <strong>{{ $count }}</strong>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading">
                    <div>
                        <h2>Follow-ups</h2>
                        <p>Keep momentum moving</p>
                    </div>
                </div>
                <div class="portal-list">
                    @forelse ($dueFollowUps as $request)
                        <a href="{{ route('admin.requests.show', $request) }}">
                            <strong>{{ $request->company ?: $request->name }}</strong>
                            <span>{{ $request->focusLabel() }} - {{ optional($request->next_action_at)->diffForHumans() }}</span>
                        </a>
                    @empty
                        <p class="portal-empty">No follow-ups are overdue.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="portal-panel">
            <div class="portal-panel__heading">
                <div>
                    <h2>Recent requests</h2>
                    <p>Latest incoming client enquiries</p>
                </div>
                <a href="{{ route('admin.requests.index') }}">Open inbox</a>
            </div>
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Client</th>
                            <th>Framework</th>
                            <th>Service</th>
                            <th>Status</th>
                            <th>Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentRequests as $request)
                            <tr>
                                <td><a href="{{ route('admin.requests.show', $request) }}">{{ $request->reference }}</a></td>
                                <td>{{ $request->company ?: $request->name }}</td>
                                <td>{{ $request->framework ?: 'Not specified' }}</td>
                                <td>{{ $request->service ?: 'Not specified' }}</td>
                                <td><span class="status-pill status-pill--{{ $request->status }}">{{ $request->statusLabel() }}</span></td>
                                <td>{{ $request->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
