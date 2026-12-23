@extends('layouts.portal')
@section('title','Internal audits')
@section('content')
<div class="portal-page compliance-tasks"><div class="portal-page-heading"><div><p class="portal-kicker">ISO 27001 · Evaluation</p><h1>Internal audits</h1><p>Plan an objective audit, record actual samples and limitations, and review the exact report. Corrective actions retain their own effectiveness decisions.</p></div></div>
@include('portal.audits.nav')
<section class="portal-panel"><form method="GET" class="portal-form"><label><span>Audit status</span><select name="filter">@foreach(['all'=>'All audits','planned'=>'Planned / returned','in_review'=>'Awaiting report review','accepted'=>'Accepted reports'] as $key=>$label)<option value="{{ $key }}" @selected($filter===$key)>{{ $label }}</option>@endforeach</select></label><button class="portal-secondary-button">Filter audits</button></form>
@forelse($audits as $audit)<article class="portal-panel"><h2><a href="{{ route('portal.audits.show',[$programme,$audit]) }}">{{ $audit->title }}</a></h2><p>{{ str($audit->status)->headline() }} · Planned {{ $audit->planned_on->toDateString() }} · Auditor {{ $audit->auditor_name }}</p></article>@empty<p>No audits match this view.</p>@endforelse{{ $audits->withQueryString()->links() }}</section>
@if($canEdit)<section class="portal-panel"><h2>Plan an internal audit</h2>@include('portal.audits.audit-search')<form method="POST" action="{{ route('portal.audits.store',$programme) }}" class="portal-form">@csrf<input type="hidden" name="request_key" value="{{ old('request_key',(string)\Illuminate\Support\Str::uuid()) }}">
<label><span>Audit title</span><input name="title" required maxlength="255" value="{{ old('title') }}"></label>
@foreach(['scope'=>'Audit scope and boundaries','criteria'=>'Audit criteria / approved procedure references','independence_basis'=>'Auditor competence and objectivity basis'] as $key=>$label)<label><span>{{ $label }}</span><textarea name="{{ $key }}" required maxlength="5000" rows="3">{{ old($key) }}</textarea></label>@endforeach
<label><span>Planned audit date</span><input type="date" name="planned_on" required value="{{ old('planned_on') }}"></label>
@foreach(['auditor_user_id'=>'Named auditor','auditee_user_id'=>'Audited process owner'] as $key=>$label)<label><span>{{ $label }}</span><select name="{{ $key }}" required><option value="">Choose an active person</option>@foreach($key==='auditor_user_id'?$auditors:$auditees as $user)<option value="{{ $user->id }}" @selected(old($key)==$user->id)>{{ $user->name }} · #{{ $user->id }}</option>@endforeach</select></label>@endforeach
<p>The auditor and audited process owner must be different people. Record how competence and objectivity were assessed.</p><label><span>Reason for this plan</span><textarea name="reason" required maxlength="2000">{{ old('reason') }}</textarea></label><button class="portal-primary-button">Plan internal audit</button></form></section>@endif
</div>
@endsection
