@extends('layouts.portal')
@section('title',$item->title)
@section('content')
<div class="portal-page compliance-evidence">
    <div class="portal-page-heading"><div><p class="portal-kicker">ISO 27001 evidence</p><h1>{{ $item->title }}</h1><p>{{ str($item->status)->headline() }} · Latest revision {{ $item->latestRevision->number }} @if($item->approvedRevision) · Approved release {{ $item->approvedRevision->number }} @endif · {{ $item->on_hold?'Disposal on hold':'No disposal hold' }}</p></div><a href="{{ route('portal.evidence.index',$programme) }}">Evidence library</a></div>
    @include('portal.registers.nav')
    @if($item->approvedRevision && !$workflow->current($programme,$item->approvedRevision))<div class="flash">Reassessment required: approved evidence has changed dependencies, expired review dates, unavailable files or changed sources. Historical decisions are preserved.</div>@endif
    @if(session()->hasOldInput('title'))<div class="flash">Unsaved values are below. Save changes or reload this page before deciding on the saved revision.</div>@endif
    <section class="portal-panel"><h2>Exact saved evidence</h2>@include('portal.evidence.revision',['revision'=>$item->latestRevision])</section>
    @php $fit=$workflow->current($programme,$item->latestRevision); $recovering=session()->hasOldInput('title'); @endphp
    @if(!$recovering && $item->status==='draft' && $canEdit && $fit)
        <section class="portal-panel"><h2>Submit saved revision</h2><form method="POST" action="{{ route('portal.evidence.decide',[$programme,$item,'submit']) }}" class="portal-form">@include('portal.evidence.exact',['decisionRevision'=>$item->latestRevision])<button class="portal-primary-button">Submit evidence for review</button></form></section>
    @endif
    @if($item->status==='in_review' && $canApprove)
        <section class="portal-panel"><h2>Client evidence review</h2>
            @if($fit)<form method="POST" action="{{ route('portal.evidence.decide',[$programme,$item,'approve']) }}" class="portal-form">@include('portal.evidence.exact',['decisionRevision'=>$item->latestRevision])<button class="portal-primary-button">Approve exact evidence revision</button></form>@endif
            <form method="POST" action="{{ route('portal.evidence.decide',[$programme,$item,'return']) }}" class="portal-form">@include('portal.evidence.exact',['decisionRevision'=>$item->latestRevision,'decisionAction'=>'return'])<button class="portal-secondary-button">Return evidence for changes</button></form>
        </section>
    @endif
    @if($item->approvedRevision && $canApprove)
        <section class="portal-panel"><h2>Withdraw an approved release</h2><p>Withdraw release {{ $item->approvedRevision->number }} if its suitability is no longer supported. Its artifact and previous decisions remain in history.</p><form method="POST" action="{{ route('portal.evidence.decide',[$programme,$item,'withdraw']) }}" class="portal-form">@include('portal.evidence.exact',['decisionRevision'=>$item->approvedRevision,'decisionAction'=>'withdraw'])<button class="portal-secondary-button">Withdraw approved evidence</button></form></section>
    @endif
    @if($canEdit && $item->status!=='in_review')<section class="portal-panel"><h2>Prepare a new revision</h2><p>Previous releases remain available. Reusing an artifact retains its original file disposal date; it does not renew retention.</p><form method="POST" enctype="multipart/form-data" action="{{ route('portal.evidence.update',[$programme,$item]) }}" class="portal-form">@include('portal.evidence.form')</form></section>@endif
    <section class="portal-panel"><h2>Version history and named decisions</h2>
        @foreach($history as $revision)<details><summary>Revision {{ $revision->number }} · {{ $revision->created_by_name }} · {{ $revision->created_at }} @if($revision->id===$item->approved_revision_id) · Current approved release @endif</summary>@include('portal.evidence.revision')</details>@endforeach
        {{ $history->withQueryString()->links() }}
    </section>
    <section class="portal-panel"><h2>Change and access log</h2>@foreach($events as $event)<p>{{ str($event->action)->headline() }} · {{ $event->actor_name }} · {{ $event->created_at }} · {{ $event->reason }}</p>@endforeach{{ $events->withQueryString()->links() }}</section>
</div>
@endsection
