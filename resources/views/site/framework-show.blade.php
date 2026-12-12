@extends('layouts.site')

@section('body_class', 'corporate-site corporate-frameworks')
@section('title', $framework->title . ' | ' . config('app.name'))
@section('meta_description', $framework->description)

@section('content')
    <section class="corporate-hero">
        <div class="container corporate-hero__grid">
            <div>
                <p class="corp-kicker">{{ $framework->meta }}</p>
                <h1>{{ $framework->title }}</h1>
                <p class="corp-lead">{{ $framework->description }}</p>
                <a class="corp-button corp-button--primary" href="/contact-us">Discuss this framework with us</a>
            </div>
        </div>
    </section>

    <section class="corp-section corp-section--soft" id="evidence">
        <div class="container">
            <div class="corp-heading">
                <div>
                    <p class="corp-kicker">Typical evidence</p>
                    <h2>What this framework makes visible</h2>
                </div>
                <p>The practical evidence and outputs that demonstrate your organisation's commitment to {{ strtolower($framework->title) }}.</p>
            </div>
            <div class="evidence-process">
                @foreach ($framework->outputs ?? [] as $output)
                    <article>
                        <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                        <h3>{{ is_string($output) ? $output : ($output['title'] ?? '') }}</h3>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="corp-section" id="related-services">
        <div class="container">
            <div class="corp-heading">
                <div>
                    <p class="corp-kicker">Available support</p>
                    <h2>Services for {{ $framework->title }}</h2>
                </div>
                <p>These services are linked directly to this framework in the central catalogue.</p>
            </div>
            <div class="framework-tabs" role="list">
                @foreach ($framework->services as $service)
                    <a class="framework-tab" href="{{ $service->publicPath() }}">{{ $service->title }}</a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="corp-section" id="related-frameworks">
        <div class="container">
            <div>
                <p class="corp-kicker">Other frameworks</p>
                <h2>Explore related standards</h2>
                <div class="framework-tabs" role="list">
                    @foreach ($siteFrameworks->where('id', '!=', $framework->id) as $fw)
                        <a class="framework-tab" href="/frameworks/{{ $fw->slug }}">
                            <span>{{ sprintf('%02d', $loop->iteration) }}</span>{{ $fw->title }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <section class="corp-final-cta">
        <div class="container corp-final-cta__inner">
            <div>
                <p class="corp-kicker">Framework support</p>
                <h2>Ready to discuss {{ $framework->title }}?</h2>
                <p>Get practical, evidence-focused support for your {{ strtolower($framework->meta ?? 'compliance') }} needs.</p>
            </div>
            <a class="corp-button corp-button--light" href="/contact-us">Get in touch</a>
        </div>
    </section>
@endsection
