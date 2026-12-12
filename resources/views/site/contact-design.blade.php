@extends('layouts.site')

@section('body_class', 'ag-public-page ag-contact')
@section('title', ($page->seo['metaTitle'] ?? 'Contact').' | Achieve GRC Consultants')
@section('meta_description', $page->seo['metaDescription'] ?? 'Start a practical conversation with Achieve GRC Consultants.')

@php
    $sections = collect($page->sections ?? [])->filter(fn ($section) => $section['isVisible'] ?? true);
    $hero = $sections->firstWhere('type', 'hero') ?? [];
    $contactSection = $sections->firstWhere('type', 'contactForm') ?? [];
    $contactEmail = data_get($siteContent, 'contact.email') ?: 'hello@achievegrc.com';
    $contactPhone = collect(data_get($siteContent, 'contact.phones', []))->first(fn ($phone) => !empty($phone['number']));
    $serviceChoices = $siteServices;
    $startStep = $errors->hasAny(['service', 'framework', 'message', 'company']) ? 1 : ($errors->any() ? 2 : 1);
@endphp

@section('content')
    <section class="ag-hero ag-hero--inner ag-contact-hero">
        <div class="container ag-hero__grid">
            <div class="ag-hero__copy" data-reveal>
                <p class="ag-eyebrow">{{ $hero['eyebrow'] ?? 'Start a conversation' }}</p>
                <h1>{{ $hero['title'] ?? 'Let’s make compliance clearer.' }}</h1>
                <p class="ag-lead">{{ $hero['subtitle'] ?? 'Tell us about your goals, challenges and priorities. We’ll listen carefully and share practical ideas for where to focus next.' }}</p>
                <p class="ag-assurance">No pressure. No jargon. Just a useful starting point.</p>
            </div>
            <figure class="ag-hero__art" data-reveal><img src="{{ asset('assets/images/contact-hero.png') }}" alt="An open Achieve GRC threshold leading toward a clear path"></figure>
        </div>
    </section>

    <section class="ag-section ag-contact-builder" data-enquiry-builder data-start-step="{{ $startStep }}">
        <div class="container ag-contact-builder__grid">
            <form method="POST" action="{{ route('site.enquiries.store') }}" class="ag-enquiry-form" novalidate>
                @csrf
                <input type="hidden" name="source_page" value="{{ $page->slug }}">

                <div class="ag-form-progress" aria-label="Enquiry progress">
                    <button class="is-active" type="button" data-enquiry-go="1"><span>1</span> Your needs</button>
                    <button type="button" data-enquiry-go="2"><span>2</span> Your details</button>
                </div>

                @if($errors->any())<div class="ag-form-errors" role="alert"><strong>Please review your enquiry.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <div data-enquiry-step="1">
                    <p class="ag-eyebrow">A useful starting point</p>
                    <h2>What can we help with?</h2>
                    <p>Choose the area that best describes your enquiry.</p>

                    <div class="ag-service-choices">
                        @foreach($serviceChoices as $service)
                            <label @class(['is-selected' => old('service') === $service->title])>
                                <input type="radio" name="service" value="{{ $service->title }}" @checked(old('service') === $service->title)>
                                <i @class(['bi', 'bi-people' => $loop->iteration === 1, 'bi-clipboard2-check' => $loop->iteration === 2, 'bi-shield-check' => $loop->iteration === 3, 'bi-gears' => $loop->iteration >= 4]) aria-hidden="true"></i>
                                <strong>{{ $service->title }}</strong>
                                <span>{{ str($service->description)->limit(100) }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('service')<p class="ag-field-error">{{ $message }}</p>@enderror
                    <p class="ag-field-error" data-enquiry-selection-error role="alert" hidden>Choose a service or framework to continue.</p>

                    <label class="ag-field"><span>Framework or standard <small>(optional when a service is selected)</small></span><select name="framework"><option value="">Select a framework</option>@foreach($siteFrameworks as $framework)<option value="{{ $framework->title }}" @selected(old('framework') === $framework->title)>{{ $framework->title }}</option>@endforeach</select></label>
                    @error('framework')<p class="ag-field-error">{{ $message }}</p>@enderror

                    <label class="ag-field"><span>Organisation</span><input type="text" name="company" value="{{ old('company') }}" autocomplete="organization" placeholder="Your organisation"></label>
                    <label class="ag-field"><span>Tell us about your goals</span><small>What are you hoping to achieve? Any specific challenges we should know about?</small><textarea name="message" rows="5" minlength="5" maxlength="5000" required placeholder="Share a few details so we can understand your priorities...">{{ old('message') }}</textarea></label>
                    @error('message')<p class="ag-field-error">{{ $message }}</p>@enderror

                    <div class="ag-form-actions"><button class="ag-button ag-button--primary" type="button" data-enquiry-next>Continue <span aria-hidden="true">&rarr;</span></button><span><i class="bi bi-lock" aria-hidden="true"></i> Secure and confidential</span></div>
                </div>

                <div data-enquiry-step="2">
                    <p class="ag-eyebrow">Your details</p>
                    <h2>How should we contact you?</h2>
                    <p>We’ll only use these details to respond to your enquiry.</p>
                    <div class="ag-form-grid">
                        <label class="ag-field"><span>Name</span><input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required placeholder="Your full name"></label>
                        <label class="ag-field"><span>Work email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required placeholder="name@organisation.com"></label>
                        <label class="ag-field"><span>Phone <small>(optional)</small></span><input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="Your phone number"></label>
                        <label class="ag-field"><span>Current compliance state <small>(optional)</small></span><select name="current_compliance_state"><option value="">Select current state</option>@foreach(\App\Models\Enquiry::COMPLIANCE_STATE_OPTIONS as $value => $label)<option value="{{ $value }}" @selected(old('current_compliance_state') === $value)>{{ $label }}</option>@endforeach</select></label>
                    </div>
                    <div class="ag-form-actions"><button class="ag-text-link" type="button" data-enquiry-back>&larr; Back</button><button class="ag-button ag-button--primary" type="submit">{{ $contactSection['submitLabel'] ?? 'Send enquiry' }} <span aria-hidden="true">&rarr;</span></button></div>
                </div>

                <noscript><p>Complete both sections and select Send enquiry, or email {{ $contactEmail }}.</p></noscript>
            </form>

            <aside class="ag-contact-aside">
                <h2>We’re here to help</h2>
                <div class="ag-contact-details">
                    <a href="mailto:{{ $contactEmail }}"><i class="bi bi-envelope" aria-hidden="true"></i><span><strong>Email</strong>{{ $contactEmail }}</span></a>
                    @if($contactPhone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $contactPhone['number']) }}"><i class="bi bi-telephone" aria-hidden="true"></i><span><strong>Phone</strong>{{ $contactPhone['number'] }}</span></a>@endif
                    <p><i class="bi bi-geo-alt" aria-hidden="true"></i><span><strong>Location</strong>Sydney, Australia</span></p>
                </div>
                <div class="ag-next-steps">
                    <h3>What happens next</h3>
                    <ol><li><span>1</span>We review your enquiry.</li><li><span>2</span>We arrange a practical conversation.</li><li><span>3</span>We agree the right next step.</li></ol>
                </div>
            </aside>
        </div>
    </section>

    <section class="ag-link-strip"><div class="container"><span>Not sure where to start?</span><a href="/services">Explore services <span aria-hidden="true">&rarr;</span></a><a href="/frameworks">Explore frameworks <span aria-hidden="true">&rarr;</span></a></div></section>
@endsection
