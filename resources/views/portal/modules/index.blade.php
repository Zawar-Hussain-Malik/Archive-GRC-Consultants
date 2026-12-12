@extends('layouts.portal')
@section('title', 'Compliance modules')
@section('content')
<div class="portal-page">
    <div class="portal-page-heading"><div><p class="portal-kicker">Management systems</p><h1>Your compliance modules</h1><p>Activate authorised standards using your company profile and a reviewed scope.</p></div><a class="portal-secondary-button" href="{{ route('portal.company.edit') }}">Company profile</a></div>
    @forelse($modules as $programme)
        <section class="portal-panel"><div class="portal-panel__heading"><div><h2>{{ $programme->module->name }}</h2><p>{{ $programme->module->edition }}</p></div><span class="status-pill">{{ $programme->label() }}</span></div>
            @if($programme->access_status !== 'requested')<a class="portal-primary-button" href="{{ route('portal.modules.show', $programme) }}">{{ $programme->current_activation_id ? 'Open workspace' : 'Review activation' }}</a>@else<p>Achieve will review and authorise access before activation.</p>@endif
        </section>
    @empty<section class="portal-panel"><h2>No authorised modules yet</h2><p>Your existing services and engagement documents remain available through the dashboard and history.</p></section>@endforelse
    @if(auth('client')->user()->role === 'account_owner' && $client->status !== 'archived')
        @foreach($available as $definition)
            @if(!$client->complianceModules()->where('compliance_module_id', $definition->id)->exists())
                <section class="portal-panel"><h2>{{ $definition->name }}</h2><p>{{ $definition->edition }}</p><form method="POST" action="{{ route('portal.modules.request') }}">@csrf<input type="hidden" name="module_code" value="{{ $definition->code }}"><button type="submit" class="portal-secondary-button">Request module access</button></form></section>
            @endif
        @endforeach
    @endif
</div>
@endsection
