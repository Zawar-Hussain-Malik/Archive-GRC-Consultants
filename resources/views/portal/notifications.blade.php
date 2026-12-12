@extends('layouts.portal')

@section('title', 'Notifications')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading"><div><p class="portal-kicker">Updates</p><h1>Notifications</h1><p>Replies, service changes, reviews and approvals that need your attention.</p></div><form method="POST" action="{{ route('portal.notifications.read-all') }}">@csrf<button class="portal-secondary-button" type="submit">Mark all read</button></form></div>
        <section class="portal-panel"><div class="notification-list">@forelse($notifications as $notification)<a @class(['notification-item', 'is-unread' => ! $notification->read_at]) href="{{ route('portal.notifications.read', $notification) }}"><span class="notification-item__mark"></span><div><strong>{{ $notification->title }}</strong><p>{{ $notification->body }}</p><small>{{ $notification->created_at->diffForHumans() }}</small></div>@unless($notification->read_at)<span class="portal-nav-badge">New</span>@endunless</a>@empty<p class="portal-empty">No notifications yet.</p>@endforelse</div>{{ $notifications->links() }}</section>
    </div>
@endsection
