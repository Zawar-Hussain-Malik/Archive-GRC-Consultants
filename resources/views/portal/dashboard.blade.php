@extends('layouts.portal')

@section('title', 'Dashboard')

@section('content')
    <div class="portal-page">
        @if(auth('client')->user()->must_change_password)
            <div class="portal-security-notice"><div><strong>Protect your portal account</strong><span>You are using a temporary password. Replace it with a private password that only you know.</span></div><a class="portal-primary-button" href="{{ route('portal.security.edit') }}">Change password</a></div>
        @endif
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">{{ $client->reference }}</p>
                <h1>Dashboard</h1>
                <p>{{ $client->company }} engagement progress.</p>
            </div>
        </div>

        @include('portal.tasks.dashboard')
        <section class="portal-metrics">
            <article class="portal-metric">
                <span>Active engagements</span>
                <strong>{{ $activeEngagements->count() }}</strong>
                <small>Not started, in progress, or on hold</small>
            </article>
            <article class="portal-metric">
                <span>Average progress</span>
                <strong>{{ $averageProgress }}%</strong>
                <small>Across all recorded engagements</small>
            </article>
            <article class="portal-metric">
                <span>Completed</span>
                <strong>{{ $completedCount }}</strong>
                <small>Finished service records</small>
            </article>
            <article class="portal-metric">
                <span>Open conversations</span>
                <strong>{{ $openConversations }}</strong>
                <small><a href="{{ route('portal.conversations.index') }}">View client inbox</a></small>
            </article>
        </section>

        @if($nextActions->isNotEmpty())
            <section class="portal-panel client-next-actions-panel"><div class="portal-panel__heading"><div><h2>Your next actions</h2><p>What is expected next across active services.</p></div></div><div class="client-next-actions-list">@foreach($nextActions as $engagement)<a href="{{ route('portal.engagements.show', $engagement) }}"><span>{{ $engagement->stageLabel() }}</span><strong>{{ $engagement->client_next_action }}</strong><small>{{ $engagement->focusLabel() }}@if($engagement->next_action_at) · due {{ $engagement->next_action_at->format('d M Y') }}@endif</small></a>@endforeach</div></section>
        @endif

        <section class="portal-panel">
            <div class="portal-panel__heading">
                <div>
                    <h2>Active engagement progress</h2>
                    <p>Current work linked to your organisation.</p>
                </div>
                <a href="{{ route('portal.history') }}">View history</a>
            </div>

            <div class="portal-list">
                @forelse ($activeEngagements as $engagement)
                    <article class="portal-list-card">
                        <div>
                            <strong><a href="{{ route('portal.engagements.show', $engagement) }}">{{ $engagement->focusLabel() }}</a></strong>
                            <span>{{ $engagement->statusLabel() }} · {{ $engagement->stageLabel() }}</span>
                            @if($engagement->client_summary)<small>{{ $engagement->client_summary }}</small>@endif
                        </div>
                        <div class="portal-progress">
                            <span>{{ $engagement->progress_percentage }}%</span>
                            <i><b style="width: {{ $engagement->progress_percentage }}%"></b></i>
                        </div>
                        <a class="portal-secondary-button" href="{{ route('portal.engagements.show', $engagement) }}">View service</a>
                    </article>
                @empty
                    <p class="portal-empty">No active engagements are currently recorded.</p>
                @endforelse
            </div>
        </section>

        @if($recentNotifications->isNotEmpty())
            <section class="portal-panel"><div class="portal-panel__heading"><div><h2>Recent notifications</h2><p>Replies and service updates from your consulting team.</p></div><a href="{{ route('portal.notifications.index') }}">View all</a></div><div class="notification-list">@foreach($recentNotifications as $notification)<a @class(['notification-item', 'is-unread' => ! $notification->read_at]) href="{{ route('portal.notifications.read', $notification) }}"><span class="notification-item__mark"></span><div><strong>{{ $notification->title }}</strong><p>{{ $notification->body }}</p><small>{{ $notification->created_at->diffForHumans() }}</small></div></a>@endforeach</div></section>
        @endif
    </div>
@endsection
