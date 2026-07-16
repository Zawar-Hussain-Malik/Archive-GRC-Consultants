@extends('layouts.portal')

@section('title', 'New request')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Service request</p>
                <h1>New request</h1>
                <p>Send a new compliance support request to your consultant.</p>
            </div>
        </div>

        <form class="portal-panel portal-form" method="POST" action="{{ route('portal.request.store') }}">
            @csrf
            <div class="portal-form-grid">
                <label>
                    <span>Framework</span>
                    <select name="framework">
                        <option value="">Not specified</option>
                        @foreach ($frameworkOptions as $framework)
                            <option value="{{ $framework }}" @selected(old('framework') === $framework)>{{ $framework }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Service</span>
                    <select name="service">
                        <option value="">Not specified</option>
                        @foreach ($serviceOptions as $service)
                            <option value="{{ $service }}" @selected(old('service') === $service)>{{ $service }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Company size</span>
                    <select name="company_size">
                        <option value="">Not specified</option>
                        @foreach ($companySizeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('company_size') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Current compliance state</span>
                    <select name="current_compliance_state">
                        <option value="">Not specified</option>
                        @foreach ($complianceStateOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('current_compliance_state') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span>Need driver</span>
                    <select name="need_driver">
                        <option value="">Not specified</option>
                        @foreach ($needDriverOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('need_driver') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="is-wide">
                    <span>Message</span>
                    <textarea name="message" rows="6" required>{{ old('message') }}</textarea>
                </label>
            </div>
            <div class="portal-form-actions">
                <a class="portal-secondary-button" href="{{ route('portal.dashboard') }}">Cancel</a>
                <button class="portal-primary-button" type="submit">Submit request</button>
            </div>
        </form>
    </div>
@endsection
