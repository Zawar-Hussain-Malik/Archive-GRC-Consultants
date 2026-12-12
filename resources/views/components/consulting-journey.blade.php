@props([
    'stages',
    'section' => [],
    'ctaHref' => '#',
    'ctaLabel' => 'Discuss your compliance journey',
])

@php
    $positions = [
        ['x' => 4, 'y' => 58],
        ['x' => 29, 'y' => 21],
        ['x' => 55, 'y' => 51],
        ['x' => 79, 'y' => 16],
    ];
    $initial = $stages[0] ?? [];
    $labels = array_replace([
        'stage' => 'Stage',
        'outcome' => 'Engagement outcome',
        'selected' => 'Selected',
    ], $section['labels'] ?? []);
@endphp

<div class="consulting-journey" data-consulting-journey data-stage-label="{{ $labels['stage'] }}" data-motion-reveal>
    <div class="consulting-journey__layout">
        <div class="consulting-journey__stage">
            <svg
                class="consulting-journey__svg"
                viewBox="0 0 960 360"
                role="img"
                aria-labelledby="consulting-journey-title consulting-journey-description"
            >
                <title id="consulting-journey-title">Consulting journey from discovery to assurance</title>
                <desc id="consulting-journey-description">Four connected stages show how an engagement moves from understanding the context to testing effectiveness and preparing for review.</desc>

                <path
                    class="consulting-journey__path consulting-journey__path--base"
                    d="M 110 254 C 190 254 245 120 350 120 S 505 225 610 225 S 760 102 860 102"
                    pathLength="100"
                    aria-hidden="true"
                />
                <path
                    class="consulting-journey__path consulting-journey__path--progress"
                    d="M 110 254 C 190 254 245 120 350 120 S 505 225 610 225 S 760 102 860 102"
                    pathLength="100"
                    aria-hidden="true"
                />
            </svg>

            <ol class="consulting-journey__nodes" aria-label="Consulting journey stages">
                @foreach ($stages as $stage)
                    @php($position = $positions[$loop->index] ?? end($positions))
                    <li style="--journey-x: {{ $position['x'] }}%; --journey-y: {{ $position['y'] }}%; --journey-order: {{ $loop->index }}">
                        <button
                            class="consulting-journey__node {{ $loop->first ? 'is-active' : '' }}"
                            type="button"
                            data-journey-node
                            data-journey-id="{{ $stage['id'] }}"
                            data-journey-index="{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', count($stages)) }}"
                            data-journey-title="{{ $stage['title'] }}"
                            data-journey-description="{{ $stage['description'] }}"
                            data-journey-outcome="{{ $stage['outcome'] }}"
                            data-journey-progress="{{ count($stages) > 1 ? round(($loop->index / (count($stages) - 1)) * 100) : 100 }}"
                            aria-label="Explore stage {{ $loop->iteration }}: {{ $stage['title'] }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span class="consulting-journey__number">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <span class="consulting-journey__node-copy">
                                <strong>{{ $stage['title'] }}</strong>
                                <span>{{ $stage['description'] }}</span>
                            </span>
                            <span class="consulting-journey__status" aria-hidden="true">{{ $labels['selected'] }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </div>

        <aside class="consulting-journey__detail" aria-live="polite" aria-label="Selected consulting stage details">
            <p class="home-kicker" data-journey-detail-index>{{ $initial ? $labels['stage'].' 01 / '.sprintf('%02d', count($stages)) : '' }}</p>
            <h3 data-journey-detail-title>{{ $initial['title'] ?? '' }}</h3>
            <p data-journey-detail-description>{{ $initial['description'] ?? '' }}</p>
            <div class="consulting-journey__outcome">
                <span>{{ $labels['outcome'] }}</span>
                <p data-journey-detail-outcome>{{ $initial['outcome'] ?? '' }}</p>
            </div>
            <a class="home-button home-button--primary" href="{{ $ctaHref }}">{{ $ctaLabel }}</a>
        </aside>
    </div>
</div>
