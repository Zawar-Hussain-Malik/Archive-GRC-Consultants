@extends('layouts.portal')

@section('title', 'Start a conversation')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading"><div><p class="portal-kicker">New query</p><h1>Start a conversation</h1><p>Connect your question to a service or send a general account query.</p></div></div>
        <form class="portal-panel portal-form conversation-compose" method="POST" action="{{ route('portal.conversations.store') }}">@csrf
            <div class="portal-form-grid">
                <label class="is-wide"><span>Subject</span><input name="subject" value="{{ old('subject') }}" required placeholder="What do you need help with?"></label>
                <label><span>Related service</span><select name="engagement_id"><option value="">General account query</option>@foreach($engagements as $engagement)<option value="{{ $engagement->id }}" @selected((string) old('engagement_id', $selectedEngagement) === (string) $engagement->id)>{{ $engagement->focusLabel() }} — {{ $engagement->statusLabel() }}</option>@endforeach</select></label>
                <label><span>Priority</span><select name="priority"><option value="normal" @selected(old('priority') === 'normal')>Normal</option><option value="high" @selected(old('priority') === 'high')>High</option></select></label>
                <label class="is-wide"><span>Message</span><textarea name="body" rows="7" required placeholder="Include the context, decision, record, or service step you want to discuss.">{{ old('body') }}</textarea></label>
            </div>
            <div class="portal-form-actions"><a class="portal-secondary-button" href="{{ route('portal.conversations.index') }}">Cancel</a><button class="portal-primary-button" type="submit">Send query</button></div>
        </form>
    </div>
@endsection
