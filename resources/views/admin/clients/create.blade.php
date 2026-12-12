@extends('layouts.admin')

@section('title', 'New client')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Client record</p>
                <h1>Add a new client</h1>
                <p>Create a central account for the organisation.</p>
            </div>
        </div>

        <form class="portal-panel portal-form client-record-form" method="POST" action="{{ route('admin.clients.store') }}">
            @include('admin.clients.form')
            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.clients.index') }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Create client</button>
            </div>
        </form>
    </div>
@endsection
