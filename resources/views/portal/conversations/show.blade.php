@extends('layouts.portal')

@section('title', $thread->subject)

@section('content')
    <div class="portal-page conversation-detail">
        <div class="portal-page-heading"><div><div class="client-profile-heading__meta"><span class="status-pill status-pill--{{ $thread->status }}">{{ $thread->statusLabel() }}</span><span>{{ $thread->priorityLabel() }} priority</span></div><h1>{{ $thread->subject }}</h1><p>@if($thread->engagement)<a href="{{ route('portal.engagements.show', $thread->engagement) }}">{{ $thread->engagement->focusLabel() }}</a>@else General account query @endif</p></div><a class="portal-secondary-button" href="{{ route('portal.conversations.index') }}">All conversations</a></div>
        <section class="portal-panel conversation-stream">
            @foreach($thread->messages as $message)
                <article @class(['conversation-message', 'conversation-message--client' => $message->sender_type === 'client', 'conversation-message--admin' => $message->sender_type === 'admin'])><div><strong>{{ $message->senderName() }}</strong><span>{{ $message->sender_type === 'admin' ? 'Achieve GRC Consultants' : 'Client team' }}</span></div><p>{{ $message->body }}</p><small>{{ $message->created_at->format('d M Y, H:i') }}</small></article>
            @endforeach
        </section>
        @if(auth('client')->user()->role !== 'viewer')
            <section class="portal-panel conversation-reply"><div class="portal-panel__heading"><div><h2>{{ $thread->status === 'resolved' ? 'Reopen with a reply' : 'Reply' }}</h2><p>Your message will be visible to the Achieve GRC consulting team.</p></div></div><form method="POST" action="{{ route('portal.conversations.reply', $thread) }}">@csrf<textarea name="body" rows="5" required placeholder="Write your reply..."></textarea><div><button class="portal-primary-button" type="submit">Send reply</button></div></form>@if($thread->status !== 'resolved')<form method="POST" action="{{ route('portal.conversations.resolve', $thread) }}">@csrf<button class="portal-secondary-button" type="submit">Mark resolved</button></form>@endif</section>
        @endif
    </div>
@endsection
