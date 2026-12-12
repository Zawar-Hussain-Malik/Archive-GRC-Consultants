@extends('layouts.admin')

@section('title', 'Client conversations')

@section('content')
    <div class="portal-page conversation-hub">
        <div class="portal-page-heading"><div><p class="portal-kicker">Client communications</p><h1>Conversations</h1><p>Queries linked to active services, completed work, and general client accounts.</p></div></div>
        <form class="portal-filters" method="GET"><label><span>Search</span><input name="search" value="{{ request('search') }}" placeholder="Subject or client"></label><label><span>Status</span><select name="status"><option value="">All statuses</option>@foreach(\App\Models\ConversationThread::STATUS_LABELS as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label><button class="portal-secondary-button" type="submit">Filter</button></form>
        <section class="portal-panel"><div class="conversation-list">@forelse($threads as $thread)<a class="conversation-list-item" href="{{ route('admin.conversations.show', $thread) }}"><span class="conversation-list-item__mark">{{ strtoupper(substr($thread->client->company, 0, 1)) }}</span><div><div><strong>{{ $thread->subject }}</strong>@if($thread->unread_messages_count)<span class="portal-nav-badge">{{ $thread->unread_messages_count }} new</span>@endif</div><p>{{ $thread->client->company }} · {{ $thread->engagement?->focusLabel() ?: 'General account query' }}</p><small>{{ $thread->messages->first()?->body ?: 'No messages' }}</small></div><aside><span class="status-pill status-pill--{{ $thread->status }}">{{ $thread->statusLabel() }}</span><small>{{ $thread->last_message_at?->diffForHumans() }}</small></aside></a>@empty<div class="portal-empty-state"><strong>No client conversations.</strong><span>New portal queries will appear here.</span></div>@endforelse</div>{{ $threads->links() }}</section>
    </div>
@endsection
