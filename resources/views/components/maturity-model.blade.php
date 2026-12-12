@props(['levels', 'section' => []])

@php
    $initial = $levels[0] ?? [];
    $labels = array_replace([
        'stage' => 'Level',
        'characteristics' => 'Typical characteristics',
        'risk' => 'Common risk',
        'next' => 'Recommended next step',
        'support' => 'Relevant consulting support',
    ], $section['labels'] ?? []);
@endphp

<div class="maturity-model" data-maturity-model data-stage-label="{{ $labels['stage'] }}" data-motion-reveal>
    <div class="maturity-model__heading">
        <div><p class="corp-kicker">{{ $section['eyebrow'] ?? '' }}</p><h2>{{ $section['title'] ?? '' }}</h2></div>
        <p>{{ $section['intro'] ?? '' }}</p>
    </div>

    <div class="maturity-model__progression" role="tablist" aria-label="Security maturity levels">
        @foreach ($levels as $level)
            <button
                class="maturity-model__level {{ $loop->first ? 'is-active' : '' }}"
                type="button"
                role="tab"
                data-maturity-level
                data-maturity-index="{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', count($levels)) }}"
                data-maturity-title="{{ $level['title'] }}"
                data-maturity-description="{{ $level['description'] }}"
                data-maturity-characteristics="{{ $level['characteristics'] }}"
                data-maturity-risk="{{ $level['risk'] }}"
                data-maturity-next="{{ $level['next'] }}"
                data-maturity-service="{{ $level['service'] }}"
                data-maturity-href="{{ $level['href'] }}"
                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                tabindex="{{ $loop->first ? '0' : '-1' }}"
                style="--maturity-level: {{ $loop->iteration }}; --maturity-order: {{ $loop->index }}"
            >
                <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                <strong>{{ $level['title'] }}</strong>
                <small>{{ $level['description'] }}</small>
            </button>
        @endforeach
    </div>

    <article class="maturity-model__detail" role="tabpanel" aria-live="polite">
        <header>
            <p class="corp-kicker" data-maturity-detail-index>{{ $labels['stage'] }} 01 / {{ sprintf('%02d', count($levels)) }}</p>
            <h3 data-maturity-detail-title>{{ $initial['title'] ?? '' }}</h3>
        </header>
        <dl>
            <div><dt>{{ $labels['characteristics'] }}</dt><dd data-maturity-detail-characteristics>{{ $initial['characteristics'] ?? '' }}</dd></div>
            <div><dt>{{ $labels['risk'] }}</dt><dd data-maturity-detail-risk>{{ $initial['risk'] ?? '' }}</dd></div>
            <div><dt>{{ $labels['next'] }}</dt><dd data-maturity-detail-next>{{ $initial['next'] ?? '' }}</dd></div>
            <div><dt>{{ $labels['support'] }}</dt><dd data-maturity-detail-service>{{ $initial['service'] ?? '' }}</dd></div>
        </dl>
        <a class="corp-button corp-button--primary" data-maturity-detail-link href="{{ $initial['href'] ?? ($section['href'] ?? '#') }}">{{ $section['linkLabel'] ?? '' }}</a>
    </article>
</div>
