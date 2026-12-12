@extends('layouts.admin')

@section('title', 'Edit '.$service->title)

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading"><div><p class="portal-kicker">Unified website catalogue</p><h1>{{ $service->title }}</h1><p>Update once; publish consistently across every website surface.</p></div><a class="portal-secondary-button" href="{{ $service->publicPath() }}" target="_blank">View service</a></div>
        <form class="portal-form" method="POST" action="{{ route('admin.services.update', $service) }}">
            @method('PATCH')
            @include('admin.services.form')
            <div class="portal-form-actions"><button class="portal-primary-button" type="submit">Save service</button></div>
        </form>
    </div>
@endsection
