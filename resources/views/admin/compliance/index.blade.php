@extends('layouts.admin')
@section('title', 'Compliance modules')
@section('content')
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Management systems</p><h1>Compliance modules</h1><p>Review authorised modules, activation progress and client requests.</p></div></div>
    <section class="portal-panel"><h2>Client workspaces</h2><div class="portal-chip-list">@forelse($clients as $client)<a href="{{ route('admin.compliance.client', $client) }}">{{ $client->company }}</a>@empty<p>No client assignments are available.</p>@endforelse</div></section>
    @forelse($programmes as $programme)<section class="portal-panel"><div class="portal-panel__heading"><div><h2>{{ $programme->client->company }} · {{ $programme->module->name }}</h2><p>{{ $programme->module->edition }} · {{ $programme->label() }}</p></div><a class="portal-secondary-button" href="{{ route('admin.compliance.client', $programme->client) }}">Review client modules</a></div></section>@empty<section class="portal-panel"><p>No module grants or requests yet. Open a client workspace to authorise its first module.</p></section>@endforelse
    {{ $programmes->links() }}
</div>
@endsection
