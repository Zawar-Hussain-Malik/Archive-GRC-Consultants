@extends('layouts.portal')
@section('title','Recurring compliance schedules')
@section('content')
<div class="portal-page compliance-tasks"><div class="portal-page-heading"><div><p class="portal-kicker">ISO 27001</p><h1>Recurring schedules</h1><p>Choose the frequency required by your actual context. No universal annual frequency is assumed.</p></div></div>
    @include('portal.tasks.nav')
    <section class="portal-panel"><h2>Configured schedules</h2>@forelse($schedules as $rule)<div class="compliance-member"><div><a href="{{ route('portal.tasks.schedule',[$programme,$rule]) }}"><strong>{{ $rule->title }}</strong></a><p>{{ $rule->status }} · {{ $rule->owner_name }} · Every {{ $rule->interval }} {{ $rule->cadence }} · Anchor {{ $rule->anchor_date->toDateString() }} · {{ $rule->timezone }}</p></div></div>@empty<p>No schedules configured yet.</p>@endforelse{{ $schedules->withQueryString()->links() }}</section>
    @if($canEdit)<section class="portal-panel"><h2>Create an operating schedule</h2><form method="GET" class="portal-form"><label><span>Find an active owner by name or #ID (up to 100 matches)</span><input name="owner_search" maxlength="200" value="{{ request('owner_search') }}"></label><button class="portal-secondary-button">Find owners</button></form><form method="POST" action="{{ route('portal.tasks.store',$programme) }}" class="portal-form">@include('portal.tasks.schedule-form')</form></section>@endif
</div>
@endsection
