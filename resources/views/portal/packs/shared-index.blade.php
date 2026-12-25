@extends('layouts.auditor')
@section('title','Shared auditor releases')
@section('content')
<h1>Shared auditor releases</h1><p>Your access is limited to the exact approved releases below and ends at each stated expiry. Other client workspace pages and files are unavailable.</p>@forelse($shares as $grant)<section class="portal-panel"><h2><a href="{{ route('portal.shared-packs.show',$grant['id']) }}">{{ $grant['title'] }}</a></h2><p>Release {{ $grant['number'] }} · Period {{ $grant['period_start'] }} to {{ $grant['period_end'] }} · Access expires {{ $grant['expires_at'] }}.</p></section>@empty<p>{{ $pages->total()===0?'No active shared releases.':'No readable releases on this page. Check other pages or contact the client.' }}</p>@endforelse{{ $pages->links() }}
@endsection
