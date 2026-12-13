@extends('layouts.portal')
@section('title','Evidence library')
@section('content')
<div class="portal-page compliance-evidence">
    <div class="portal-page-heading"><div><p class="portal-kicker">ISO 27001</p><h1>Evidence library</h1><p>Provide actual operating records, link their scope and period, and request named client review.</p></div></div>
    @include('portal.registers.nav')
    @if(!$policy)<div class="flash">Your administrator must select evidence retention before uploads are enabled.</div>@else<p>New files have a selected retention period of {{ $policy->retention_days }} days. Existing file disposal dates remain unchanged.</p>@endif
    @if(!$sources)<div class="flash">Approve the current company information and matching ISO activation before preparing evidence.</div>@endif
    <section class="portal-panel"><h2>Evidence records</h2>
        @forelse($items as $evidence)
            <div class="compliance-member"><div><a href="{{ route('portal.evidence.show',[$programme,$evidence]) }}"><strong>{{ $evidence->title }}</strong></a><p>{{ str($evidence->status)->headline() }} · Latest revision {{ $evidence->latestRevision->number }} @if($evidence->approvedRevision) · Approved release {{ $evidence->approvedRevision->number }} · {{ $workflow->current($programme,$evidence->approvedRevision)?'Current client-approved evidence':'Reassessment required / unavailable' }} @endif</p></div></div>
        @empty<p>No evidence uploaded yet.</p>@endforelse
        {{ $items->withQueryString()->links() }}
    </section>
    @if($canEdit)<section class="portal-panel"><h2>Upload evidence</h2><p>Choices show up to 100 matches per type. Search the references and owners above before preparing the upload.</p><form method="POST" enctype="multipart/form-data" action="{{ route('portal.evidence.store',$programme) }}" class="portal-form">@include('portal.evidence.form')</form></section>@endif
</div>
@endsection
