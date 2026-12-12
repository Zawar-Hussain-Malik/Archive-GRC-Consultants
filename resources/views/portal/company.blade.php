@extends('layouts.portal')
@section('title', 'Company profile')
@section('content')
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Organisation</p><h1>Company profile</h1><p>Maintain shared company information once and reuse an approved baseline in your standards modules.</p></div><a class="portal-secondary-button" href="{{ route('portal.modules.index') }}">Your modules</a></div>
    @unless($canWrite)<div class="flash">Read-only access. An active member or account owner can prepare company information.</div>@endunless
    <section class="portal-panel"><h2>Current draft</h2><p>Saving a draft preserves prior approvals. An account owner confirms the legal name, services, sites and named management roles before the profile can support activation.</p>
        <form class="portal-form" method="POST" action="{{ route('portal.company.update') }}">@csrf @method('PATCH') @include('compliance.company-fields')</form>
    </section>
    @if(!session()->hasOldInput('version') && $canApprove && $profile && (!$profile->currentRevision || $profile->currentRevision->content_hash !== hash('sha256', json_encode($profile->draft, JSON_THROW_ON_ERROR))))
        <section class="portal-panel"><h2>Approve the saved company draft</h2><p>Review the saved information before confirming. Any unsaved form edits must be saved first.</p><form method="POST" action="{{ route('portal.company.approve') }}" class="portal-form">@csrf<input type="hidden" name="version" value="{{ $profile->version }}"><label><input type="checkbox" name="confirm" value="1" required> I reviewed the saved company information and confirm this declared baseline.</label><button class="portal-primary-button" type="submit">Approve company baseline</button></form></section>
    @endif
    @include('compliance.company-history')
</div>
@endsection
