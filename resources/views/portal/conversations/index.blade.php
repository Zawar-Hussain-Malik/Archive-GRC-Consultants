@extends('layouts.portal')

@section('title', 'Conversations')

@section('content')
    <div class="portal-page conversation-hub">
        <div class="portal-page-heading">
            <div><p class="portal-kicker">Client inbox</p><h1>Conversations</h1><p>Ask about a current service, completed work, or your account generally.</p></div>
            @if(auth('client')->user()->role !== 'viewer')<a class="portal-primary-button" href="{{ route('portal.conversations.create') }}">Start a conversation</a>@endif
        </div>
        <form class="portal-filters" method="GET"><label><span>Status</span><select name="status"><option value="">All conversations</option>@foreach(\App\Models\ConversationThread::STATUS_LABELS as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label><button class="portal-secondary-button" type="submit">Filter</button></form>
        <section class="portal-panel">
            <div class="conversation-list">
                @forelse($threads as $thread)
                    <a class="conversation-list-item" href="{{ route('portal.conversations.show', $thread) }}">
                        <span class="conversation-list-item__mark">{{ strtoupper(substr($thread->subject, 0, 1)) }}</span>
                        <div><div><strong>{{ $thread->subject }}</strong>@if($thread->unread_messages_count)<span class="portal-nav-badge">{{ $thread->unread_messages_count }} new</span>@endif</div><p>{{ $thread->engagement?->focusLabel() ?: 'General account query' }}</p><small>{{ $thread->messages->first()?->body ?: 'No messages' }}</small></div>
                        <aside><span class="status-pill status-pill--{{ $thread->status }}">{{ $thread->statusLabel() }}</span><small>{{ $thread->last_message_at?->diffForHumans() }}</small></aside>
                    </a>
                @empty
                    <div class="portal-empty-state"><strong>No conversations yet.</strong><span>Start a query whenever you need clarification or support.</span></div>
                @endforelse
            </div>
            {{ $threads->links() }}
        </section>
    </div>
@endsection
