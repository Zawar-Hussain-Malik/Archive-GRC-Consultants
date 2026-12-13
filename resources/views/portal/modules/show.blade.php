@extends('layouts.portal')
@section('title', $programme->module->name.' workspace')
@section('content')
@php
    $recovering = session()->hasOldInput('version');
    $context = $programme->draft ?? [];
    $approvedCompany = $profile?->currentRevision?->data ?? [];
    $defaults = ['services' => implode("\n", $approvedCompany['services'] ?? []), 'sites' => implode("\n", $approvedCompany['sites'] ?? []), 'management_name' => data_get($approvedCompany, 'people.0.name', ''), 'management_title' => data_get($approvedCompany, 'people.0.title', '')];
    $inReview = $programme->onboarding_status === 'in_review';
@endphp
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Management system</p><h1>{{ $programme->module->name }}</h1><p>{{ $programme->module->edition }} · {{ $programme->label() }}</p></div><div class="portal-heading-actions"><a href="{{ route('portal.modules.index') }}" class="portal-secondary-button">All modules</a><a href="{{ route('portal.company.edit') }}" class="portal-secondary-button">Company profile</a></div></div>
    <section class="portal-panel"><h2>Bring your existing documents</h2><p>Upload company information, existing ISO documents or a ZIP. Review extracted suggestions before updating your drafts, or continue with the manual forms below.</p><a class="portal-secondary-button" href="{{ route('portal.imports.index', $programme) }}">Import existing documents</a></section>
    <section class="portal-panel"><h2>Policies and procedures</h2><p>Prepare controlled documents from approved company and ISO context, with client approval, revision history and change logs.</p><a class="portal-secondary-button" href="{{ route('portal.controlled-documents.index',$programme) }}">Controlled document library</a></section>
    <section class="portal-panel"><h2>Assets, risks, applicability and evidence</h2><p>Maintain asset ownership, assessed risks, treatment plans and explicit control decisions with named client approvals.</p><div class="portal-heading-actions"><a class="portal-secondary-button" href="{{ route('portal.registers.index',[$programme,'assets']) }}">Asset and risk registers</a><a class="portal-secondary-button" href="{{ route('portal.evidence.index',$programme) }}">Evidence library</a><a class="portal-secondary-button" href="{{ route('portal.soa.index',$programme) }}">Statement of Applicability</a></div></section>
    @if($programme->access_status !== 'granted')<div class="flash">Read-only: {{ $programme->label() }}. Existing approved baselines remain available.</div>@endif
    @if(!$profile?->currentRevision)<div class="flash">An account owner must approve the company profile before activation can be submitted.</div>@else<p>Current company baseline: revision {{ $profile->currentRevision->number }} · {{ $profile->currentRevision->data['legal_name'] }}.</p>@endif
    @if($programme->currentActivation)
        <section class="portal-panel"><h2>Declared activation baseline</h2><p>Revision {{ $programme->currentActivation->number }} · Approved by {{ $programme->currentActivation->approved_by_name }} on {{ $programme->currentActivation->approved_at->format('d M Y H:i') }} · Company revision {{ $programme->currentActivation->profileRevision->number }}.</p><p>Your setup baseline is approved. This records declared scope and context; certification and control effectiveness require separate evidence and assessment.</p><p>{{ $programme->currentActivation->context['scope_statement'] ?? '' }}</p>
            @if($profile?->current_revision_id !== $programme->currentActivation->company_profile_revision_id)<div class="flash">The company baseline has changed. Prepare and approve updated activation details when appropriate; the earlier approved snapshot remains preserved.</div>@endif
        </section>
    @endif
    @if($recovering)<div class="flash">Your unsaved input is shown below. Correct and save it before submitting. <a href="{{ route('portal.modules.show', $programme) }}">Reload saved setup</a></div>@endif
    <section class="portal-panel"><h2>{{ $inReview ? 'Submitted setup for review' : 'Activation details' }}</h2><p>Describe your actual organisation and proposed ISMS scope. Where a detail is not yet determined, record that explicitly and explain the follow-up needed.</p>
        @if($canEdit && !$inReview)
            <form method="POST" action="{{ route('portal.modules.save', $programme) }}" class="portal-form">@csrf @method('PATCH')<input type="hidden" name="version" value="{{ old('version', $programme->version) }}"><div class="portal-form-grid">
                @foreach($fields as $key => $label)<label class="is-wide"><span>{{ $label }}</span><textarea name="{{ $key }}" rows="{{ in_array($key, ['management_name', 'management_title', 'security_responsibility']) ? 2 : 3 }}" maxlength="5000">{{ old($key, $context[$key] ?? $defaults[$key] ?? '') }}</textarea></label>@endforeach
                <label><span>Is climate change relevant to this ISMS?</span><select name="climate_relevance"><option value="">Select an assessment</option>@foreach(['relevant' => 'Relevant', 'not_relevant' => 'Not relevant', 'undetermined' => 'Not yet determined'] as $value => $label)<option value="{{ $value }}" @selected(old('climate_relevance', $context['climate_relevance'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></label>
            </div><button type="submit" class="portal-primary-button">Save activation draft</button></form>
        @else
            <dl class="portal-info-grid">@foreach($fields as $key => $label)<div><dt>{{ $label }}</dt><dd class="compliance-prewrap">{{ $context[$key] ?? 'Not recorded' }}</dd></div>@endforeach<div><dt>Climate relevance</dt><dd>{{ str($context['climate_relevance'] ?? 'Not recorded')->replace('_', ' ')->headline() }}</dd></div></dl>
        @endif
    </section>
    @if(!$recovering && $canEdit && $programme->onboarding_status === 'draft')
        <section class="portal-panel"><h2>Submit saved setup</h2><p>The submission will reference the current approved company baseline. Save any form edits first.</p><form method="POST" action="{{ route('portal.modules.submit', $programme) }}" class="portal-form">@csrf<input type="hidden" name="company_profile_revision_id" value="{{ $profile?->current_revision_id }}"><input type="hidden" name="version" value="{{ $programme->version }}"><label><input type="checkbox" name="confirm" value="1" required> I reviewed the saved scope and context and am submitting them for approval.</label><button type="submit" class="portal-primary-button">Submit for approval</button></form></section>
    @endif
    @if(!$recovering && $canApprove && $inReview)
        <section class="portal-panel"><h2>Approve submitted baseline</h2><p>Review the submitted details above and company revision {{ $programme->submittedProfile?->number }} below. Approval applies to this exact submission.</p>
            @if($programme->submittedProfile)<details><summary>Submitted company baseline</summary>@include('compliance.company-summary', ['snapshot' => $programme->submittedProfile->data])</details>@endif
            <form method="POST" action="{{ route('portal.modules.approve', $programme) }}" class="portal-form">@csrf<input type="hidden" name="version" value="{{ $programme->version }}"><label><input type="checkbox" name="confirm" value="1" required> I confirm this declared company context and activation scope.</label><button type="submit" class="portal-primary-button">Approve and activate</button></form>
            <form method="POST" action="{{ route('portal.modules.return', $programme) }}" class="portal-form">@csrf<input type="hidden" name="version" value="{{ $programme->version }}"><label><span>Changes needed</span><textarea name="reason" rows="3" maxlength="2000" required></textarea></label><button type="submit" class="portal-secondary-button">Return for changes</button></form>
        </section>
    @endif
    <section class="portal-panel"><h2>Programme roles</h2><p>Account owners manage access. A programme manager or contributor prepares setup; an activation approver reviews it. Read-only accounts cannot receive write or approval permissions.</p>
        @foreach($programme->members as $member)<div class="compliance-member"><p>{{ $member->user?->name ?? 'Former user' }} · {{ \App\Models\ClientModuleMember::ROLES[$member->role] ?? $member->role }}</p>@if($canManage)<form method="POST" action="{{ route('portal.modules.members.remove', [$programme, $member->client_user_id]) }}">@csrf @method('DELETE')<button type="submit" class="portal-secondary-button">Remove role</button></form>@endif</div>@endforeach
        @if($canManage)<form method="POST" action="{{ route('portal.modules.members', $programme) }}" class="portal-form">@csrf<div class="portal-form-grid"><label><span>Client user</span><select name="client_user_id" required>@foreach($users as $user)<option value="{{ $user->id }}">{{ $user->name }} · {{ $user->roleLabel() }}</option>@endforeach</select></label><label><span>Programme role</span><select name="role">@foreach(\App\Models\ClientModuleMember::ROLES as $role => $label)<option value="{{ $role }}">{{ $label }}</option>@endforeach</select></label></div><button type="submit" class="portal-secondary-button">Assign programme role</button></form>@endif
    </section>
    @if($programme->activations->isNotEmpty())<section class="portal-panel"><h2>Activation history</h2>@foreach($programme->activations as $snapshot)<details><summary>Baseline {{ $snapshot->number }} · {{ $snapshot->approved_by_name }} · {{ $snapshot->approved_at->format('d M Y H:i') }}</summary><p>Company revision {{ $snapshot->profileRevision->number }}</p><dl class="portal-info-grid">@foreach($fields as $key => $label)<div><dt>{{ $label }}</dt><dd class="compliance-prewrap">{{ $snapshot->context[$key] ?? 'Not recorded' }}</dd></div>@endforeach<div><dt>Climate relevance</dt><dd>{{ str($snapshot->context['climate_relevance'] ?? 'Not recorded')->replace('_', ' ')->headline() }}</dd></div></dl></details>@endforeach</section>@endif
    @include('compliance.events')
</div>
@endsection
