@extends('layouts.site')

@section('body_class', 'corporate-site corporate-services')
@section('title', $service->title.' | '.config('app.name'))
@section('meta_description', $service->description)

@section('content')
    <section class="corporate-hero">
        <div class="container corporate-hero__grid">
            <div>
                <p class="corp-kicker">{{ $service->meta ?: 'Consulting service' }}</p>
                <h1>{{ $service->title }}</h1>
                <p class="corp-lead">{{ $service->description }}</p>
                <a class="corp-button corp-button--primary" href="/contact-us">Discuss this service</a>
            </div>
        </div>
    </section>

    <section class="corp-section corp-section--soft">
        <div class="container">
            <div class="corp-heading">
                <div><p class="corp-kicker">Practical outputs</p><h2>What this service produces</h2></div>
            </div>
            <div class="evidence-process">
                @foreach ($service->outputs ?? [] as $output)
                    <article><span>{{ sprintf('%02d', $loop->iteration) }}</span><h3>{{ $output }}</h3></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="corp-section">
        <div class="container">
            <div class="corp-heading">
                <div><p class="corp-kicker">Applicable frameworks</p><h2>Use this service across the supported catalogue</h2></div>
            </div>
            <div class="framework-tabs">
                @foreach ($service->frameworks as $framework)
                    <a class="framework-tab" href="{{ $framework->publicPath() }}">{{ $framework->title }}</a>
                @endforeach
            </div>
        </div>
    </section>
@endsection
