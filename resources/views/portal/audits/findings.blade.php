@extends('layouts.portal')
@section('title','Findings and corrective actions')
@section('content')
<div class="portal-page compliance-tasks"><div class="portal-page-heading"><div><p class="portal-kicker">ISO 27001 · Improvement</p><h1>Findings and corrective actions</h1><p>Record observed issues, corrections, causes and actual corrective action. Closure requires a separate effectiveness decision.</p></div></div>@include('portal.audits.nav')
<section class="portal-metrics"><article class="portal-metric"><span>Outstanding actions</span><strong>{{ $outstanding }}</strong></article><article class="portal-metric"><span>Overdue actions</span><strong>{{ $overdue }}</strong></article></section>
<section class="portal-panel"><form method="GET" class="portal-form"><label><span>Action status</span><select name="filter">@foreach(['outstanding'=>'Outstanding','overdue'=>'Overdue','in_review'=>'Awaiting effectiveness check','closed'=>'Closed after verification','all'=>'All records'] as $key=>$label)<option value="{{ $key }}" @selected($filter===$key)>{{ $label }}</option>@endforeach</select></label><button class="portal-secondary-button">Filter actions</button></form>@include('portal.audits.rows')</section>
@if($canEdit)<section class="portal-panel"><h2>Record a finding from another source</h2><p>For an audit finding, open the planned audit so its report includes the finding.</p>@include('portal.audits.search')@include('portal.audits.finding-form')</section>@endif</div>
@endsection
