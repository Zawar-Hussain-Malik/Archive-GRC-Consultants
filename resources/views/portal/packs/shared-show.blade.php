@extends('layouts.auditor')
@section('title',$body['configuration']['title'])
@section('content')
<h1>Approved auditor release {{ $release->number }}</h1><p>Read-only exact release · Access expires {{ $share->expires_at->utc()->toIso8601String() }}.</p><nav class="pack-print-action"><a href="{{ route('portal.shared-packs.download',$share) }}">Download frozen JSON</a><a href="{{ route('portal.shared-packs.print',$share) }}">Printable view (use browser Print)</a></nav><section class="portal-panel"><h2>Named client release decision</h2><p>{{ $approval->actor_name }} · {{ $approval->created_at }}.</p><p>{{ $approval->data['decision_basis'] }}</p><p>Approved snapshot hash <span class="pack-hash">{{ $release->content_hash }}</span>.</p></section>@include('portal.packs.content')
@endsection
