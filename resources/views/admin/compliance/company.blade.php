@extends('layouts.admin')
@section('title', $client->company.' · Company baseline')
@section('content')
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Company knowledge</p><h1>{{ $client->company }}</h1><p>Prepare a draft for the client account owner to review and approve. Staff edits do not change previously approved snapshots.</p></div><a class="portal-secondary-button" href="{{ route('admin.compliance.client', $client) }}">Client modules</a></div>
    <section class="portal-panel"><h2>Company draft</h2><form method="POST" action="{{ route('admin.compliance.company.save', $client) }}" class="portal-form">@csrf @method('PATCH') @include('compliance.company-fields')</form></section>
    @include('compliance.company-history')
</div>
@endsection
