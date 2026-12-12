@extends('layouts.admin')

@section('title', 'Add service')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading"><div><p class="portal-kicker">Unified website catalogue</p><h1>Add service</h1></div><a class="portal-secondary-button" href="{{ route('admin.services.index') }}">Back</a></div>
        <form class="portal-form" method="POST" action="{{ route('admin.services.store') }}">
            @include('admin.services.form')
            <div class="portal-form-actions"><button class="portal-primary-button" type="submit">Create service</button></div>
        </form>
    </div>
@endsection
