@extends('layouts.admin')

@section('title', 'New request')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Manual intake</p>
                <h1>Add a new request</h1>
                <p>Capture a phone, email or referral enquiry.</p>
            </div>
        </div>

        <form class="portal-panel portal-form" method="POST" action="{{ route('admin.requests.store') }}">
            @include('admin.enquiries.form')
            <div class="portal-form-actions">
                <a class="portal-secondary-button" href="{{ route('admin.requests.index') }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Create request</button>
            </div>
        </form>
    </div>
@endsection
