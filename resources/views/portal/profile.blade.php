@extends('layouts.portal')

@section('title', 'Profile')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading"><div><p class="portal-kicker">Your account</p><h1>Profile and preferences</h1><p>Manage the contact information used for your portal account.</p></div><a class="portal-secondary-button" href="{{ route('portal.security.edit') }}">Change password</a></div>
        <div class="client-profile-grid">
            <form class="portal-panel portal-form" method="POST" action="{{ route('portal.profile.update') }}">@csrf @method('PATCH')
                <div class="portal-panel__heading"><div><h2>Personal details</h2><p>Your username remains your email address.</p></div></div>
                <div class="portal-form-grid"><label><span>Name</span><input name="name" value="{{ old('name', $clientUser->name) }}" required></label><label><span>Job title</span><input name="title" value="{{ old('title', $clientUser->title) }}"></label><label><span>Email / username</span><input type="email" name="email" value="{{ old('email', $clientUser->email) }}" required></label><label><span>Phone</span><input name="phone" value="{{ old('phone', $clientUser->phone) }}"></label><label class="is-wide"><span>Timezone</span><select name="timezone">@foreach($timezones as $timezone)<option value="{{ $timezone }}" @selected(old('timezone', $clientUser->timezone) === $timezone)>{{ $timezone }}</option>@endforeach</select></label></div>
                <label class="portal-checkbox"><input type="checkbox" name="portal_updates" value="1" @checked(old('portal_updates', data_get($clientUser->notification_preferences, 'portal_updates', true)))><span>Show service and conversation notifications in my portal</span></label>
                <label class="portal-checkbox"><input type="checkbox" name="email_updates" value="1" @checked(old('email_updates', data_get($clientUser->notification_preferences, 'email_updates', false)))><span>Email me when services, milestones, documents or conversations are updated</span></label>
                <div class="portal-form-actions"><button class="portal-primary-button" type="submit">Save profile</button></div>
            </form>
            <aside class="portal-panel client-attention-card"><div class="portal-panel__heading"><div><h2>Organisation access</h2><p>Managed by Achieve GRC Consultants.</p></div></div><div class="client-attention-list"><article><span>Organisation</span><strong>{{ $clientUser->client->company }}</strong></article><article><span>Access role</span><strong>{{ $clientUser->roleLabel() }}</strong></article><article><span>Portal status</span><strong>{{ $clientUser->is_active ? 'Active' : 'Inactive' }}</strong></article><article><span>Last sign-in</span><strong>{{ $clientUser->last_login_at?->format('d M Y, H:i') ?: 'Not recorded' }}</strong></article></div></aside>
        </div>
    </div>
@endsection
