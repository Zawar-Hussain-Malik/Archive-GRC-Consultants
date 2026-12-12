@extends('layouts.admin')

@section('title', 'Landing page')

@section('content')
    @php
        $heroButtons = collect($hero['buttons'] ?? [])->values();
        $processSteps = collect(['Plan', 'Do', 'Check', 'Act'])->map(function ($title, $index) use ($process) {
            return [
                'title' => $title,
                'description' => data_get($process, "steps.{$index}.description", data_get($process, "items.{$index}.description", '')),
            ];
        });
    @endphp

    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>Landing page</h1>
                <p>Edit the important copy while the page layout, responsive design, services, and standards remain protected.</p>
            </div>
            <a class="portal-secondary-button" href="{{ route('site.home') }}" target="_blank">Preview website</a>
        </div>

        <form class="portal-form" method="POST" action="{{ route('admin.landing.update') }}">
            @csrf
            @method('PATCH')

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Search preview</h2><p>The title and description used by search engines and shared links.</p></div></div>
                <div class="portal-form-grid">
                    <label class="is-wide"><span>Page title</span><input name="seo_meta_title" value="{{ old('seo_meta_title', data_get($page->seo, 'metaTitle', $page->title)) }}" required maxlength="160"></label>
                    <label class="is-wide"><span>Meta description</span><textarea name="seo_meta_description" rows="3" maxlength="320">{{ old('seo_meta_description', data_get($page->seo, 'metaDescription')) }}</textarea></label>
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Hero</h2><p>The first message visitors see. The visual treatment remains fixed.</p></div></div>
                <div class="portal-form-grid">
                    <label><span>Eyebrow</span><input name="hero[eyebrow]" value="{{ old('hero.eyebrow', $hero['eyebrow'] ?? '') }}"></label>
                    <label class="is-wide"><span>Main heading</span><input name="hero[title]" value="{{ old('hero.title', $hero['title'] ?? '') }}" required></label>
                    <label class="is-wide"><span>Supporting message</span><textarea name="hero[subtitle]" rows="4" required>{{ old('hero.subtitle', $hero['subtitle'] ?? '') }}</textarea></label>
                    <label><span>Primary action label</span><input name="hero[primary_label]" value="{{ old('hero.primary_label', data_get($heroButtons, '0.label')) }}" required></label>
                    <label><span>Primary action destination</span><input name="hero[primary_href]" value="{{ old('hero.primary_href', data_get($heroButtons, '0.href')) }}" required></label>
                    <label><span>Secondary action label</span><input name="hero[secondary_label]" value="{{ old('hero.secondary_label', data_get($heroButtons, '1.label')) }}"></label>
                    <label><span>Secondary action destination</span><input name="hero[secondary_href]" value="{{ old('hero.secondary_href', data_get($heroButtons, '1.href')) }}"></label>
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Trust statements</h2><p>Short signals shown immediately below the hero.</p></div></div>
                <div class="portal-form-grid">
                    <label class="is-wide"><span>Trust statements</span><textarea name="trust[items]" rows="5" placeholder="One statement per line">{{ old('trust.items', collect($trust['items'] ?? [])->pluck('title')->implode("\n")) }}</textarea></label>
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading">
                    <div><h2>Services introduction</h2><p>Services are managed in the published catalogue; this introduction links visitors to it.</p></div>
                    <a class="portal-secondary-button" href="{{ route('admin.services.index') }}">Manage services</a>
                </div>
                <div class="portal-form-grid">
                    <label><span>Eyebrow</span><input name="services[eyebrow]" value="{{ old('services.eyebrow', $services['eyebrow'] ?? '') }}"></label>
                    <label class="is-wide"><span>Section heading</span><input name="services[title]" value="{{ old('services.title', $services['title'] ?? '') }}" required></label>
                    <label class="is-wide"><span>Introduction</span><textarea name="services[intro]" rows="3">{{ old('services.intro', $services['intro'] ?? '') }}</textarea></label>
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Why choose us</h2><p>Edit the section introduction without changing its designed feature layout.</p></div></div>
                <div class="portal-form-grid">
                    <label><span>Eyebrow</span><input name="why[eyebrow]" value="{{ old('why.eyebrow', $why['eyebrow'] ?? '') }}"></label>
                    <label class="is-wide"><span>Section heading</span><input name="why[title]" value="{{ old('why.title', $why['title'] ?? '') }}" required></label>
                    <label class="is-wide"><span>Supporting copy</span><textarea name="why[body]" rows="4">{{ old('why.body', $why['body'] ?? '') }}</textarea></label>
                    <label><span>Link label</span><input name="why[linkLabel]" value="{{ old('why.linkLabel', $why['linkLabel'] ?? '') }}"></label>
                    <label><span>Link destination</span><input name="why[href]" value="{{ old('why.href', $why['href'] ?? '') }}"></label>
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading">
                    <div><h2>Standards introduction</h2><p>Frameworks are managed in the published catalogue; this introduction links visitors to it.</p></div>
                    <a class="portal-secondary-button" href="{{ route('admin.frameworks.index') }}">Manage standards</a>
                </div>
                <div class="portal-form-grid">
                    <label><span>Eyebrow</span><input name="standards[eyebrow]" value="{{ old('standards.eyebrow', $standards['eyebrow'] ?? '') }}"></label>
                    <label class="is-wide"><span>Section heading</span><input name="standards[title]" value="{{ old('standards.title', $standards['title'] ?? '') }}" required></label>
                    <label class="is-wide"><span>Introduction</span><textarea name="standards[intro]" rows="3">{{ old('standards.intro', $standards['intro'] ?? '') }}</textarea></label>
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>PDCA cycle</h2><p>Edit the introduction and descriptions. The official Plan, Do, Check, Act step names remain protected.</p></div></div>
                <div class="portal-form-grid">
                    <label><span>Eyebrow</span><input name="process[eyebrow]" value="{{ old('process.eyebrow', $process['eyebrow'] ?? '') }}"></label>
                    <label class="is-wide"><span>Section heading</span><input name="process[title]" value="{{ old('process.title', $process['title'] ?? '') }}" required></label>
                    <label class="is-wide"><span>Introduction</span><textarea name="process[intro]" rows="3">{{ old('process.intro', $process['intro'] ?? '') }}</textarea></label>
                </div>
                <div class="settings-repeaters">
                    <h3>Plan, Do, Check, Act descriptions</h3>
                    @foreach ($processSteps as $index => $step)
                        <label class="is-wide">
                            <span>{{ $step['title'] }}</span>
                            <textarea name="process[steps][{{ $index }}][description]" rows="3" maxlength="400">{{ old('process.steps.'.$index.'.description', $step['description']) }}</textarea>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="portal-panel">
                <div class="portal-panel__heading"><div><h2>Final call to action</h2><p>The closing message that directs visitors to the contact page.</p></div></div>
                <div class="portal-form-grid">
                    <label class="is-wide"><span>Heading</span><input name="contact[title]" value="{{ old('contact.title', $contact['title'] ?? '') }}" required></label>
                    <label class="is-wide"><span>Supporting copy</span><textarea name="contact[body]" rows="3">{{ old('contact.body', $contact['body'] ?? '') }}</textarea></label>
                    <label><span>Button label</span><input name="contact[submitLabel]" value="{{ old('contact.submitLabel', $contact['submitLabel'] ?? '') }}" required></label>
                </div>
            </section>

            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('site.home') }}" target="_blank">Preview website</a>
                <button class="portal-primary-button" type="submit">Save landing page</button>
            </div>
        </form>
    </div>
@endsection
