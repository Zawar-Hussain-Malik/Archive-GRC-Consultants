@props(['stages', 'section' => []])

@php
    $positions = [
        ['x' => 39, 'y' => 1],
        ['x' => 71, 'y' => 13],
        ['x' => 76, 'y' => 43],
        ['x' => 62, 'y' => 73],
        ['x' => 30, 'y' => 78],
        ['x' => 3, 'y' => 56],
        ['x' => 5, 'y' => 19],
    ];
    $paths = [
        'M 360 80 C 440 80, 505 108, 555 150',
        'M 555 150 C 600 188, 620 235, 610 285',
        'M 610 285 C 600 345, 555 400, 500 425',
        'M 500 425 C 430 460, 350 470, 270 455',
        'M 270 455 C 190 440, 130 392, 110 340',
        'M 110 340 C 88 270, 105 210, 140 160',
        'M 140 160 C 190 105, 275 80, 360 80',
    ];
    $initial = $stages[0] ?? [];
    $labels = array_replace([
        'center' => 'Governance Operating Cycle',
        'mobileCenter' => 'Continuous operating cycle',
        'stage' => 'Stage',
        'support' => 'Related consulting support',
    ], $section['labels'] ?? []);
@endphp

<div class="governance-lifecycle" data-governance-lifecycle data-stage-label="{{ $labels['stage'] }}" data-motion-reveal>
    <div class="governance-lifecycle__layout">
        <div class="governance-lifecycle__stage">
            <svg
                class="governance-lifecycle__svg"
                viewBox="0 0 720 540"
                role="img"
                aria-labelledby="governance-lifecycle-title governance-lifecycle-description"
            >
                <title id="governance-lifecycle-title">Continuous governance lifecycle</title>
                <desc id="governance-lifecycle-description">Seven connected stages move from policy development through controls, monitoring, audit, review, corrective action and continuous improvement.</desc>
                <defs>
                    <marker id="lifecycle-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto-start-reverse">
                        <path d="M 0 0 L 10 5 L 0 10 z" />
                    </marker>
                </defs>
                @foreach ($stages as $stage)
                    <path
                        class="governance-lifecycle__line {{ $loop->first || $loop->last ? 'is-active' : '' }}"
                        data-lifecycle-line="{{ $stage['id'] }}"
                        d="{{ $paths[$loop->index] }}"
                        style="--lifecycle-order: {{ $loop->index }}"
                        marker-end="url(#lifecycle-arrow)"
                        aria-hidden="true"
                    />
                @endforeach
                <g class="governance-lifecycle__center" aria-hidden="true">
                    <rect x="270" y="230" width="180" height="80" rx="4" />
                    <text x="360" y="275" text-anchor="middle">{{ $labels['center'] }}</text>
                </g>
            </svg>

            <div class="governance-lifecycle__mobile-center" aria-hidden="true">
                <span>{{ $labels['mobileCenter'] }}</span>
                <strong>{{ $labels['center'] }}</strong>
            </div>

            <ol class="governance-lifecycle__nodes" aria-label="Governance lifecycle stages">
                @foreach ($stages as $stage)
                    @php($position = $positions[$loop->index] ?? $positions[array_key_last($positions)])
                    <li style="--lifecycle-x: {{ $position['x'] }}%; --lifecycle-y: {{ $position['y'] }}%; --lifecycle-order: {{ $loop->index }}">
                        <button
                            class="governance-lifecycle__node {{ $loop->first ? 'is-active' : '' }}"
                            type="button"
                            data-lifecycle-node
                            data-lifecycle-id="{{ $stage['id'] }}"
                            data-lifecycle-index="{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', count($stages)) }}"
                            data-lifecycle-title="{{ $stage['title'] }}"
                            data-lifecycle-description="{{ $stage['description'] }}"
                            data-lifecycle-service="{{ $stage['service'] }}"
                            data-lifecycle-href="{{ $stage['href'] }}"
                            aria-label="Explore {{ $stage['title'] }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        >
                            <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                            <strong>{{ $stage['title'] }}</strong>
                        </button>
                    </li>
                @endforeach
            </ol>
        </div>

        <aside class="governance-lifecycle__detail" aria-live="polite" aria-label="Selected governance stage details">
            <p class="corp-kicker" data-lifecycle-detail-index>{{ $initial ? $labels['stage'].' 01 / '.sprintf('%02d', count($stages)) : '' }}</p>
            <h3 data-lifecycle-detail-title>{{ $initial['title'] ?? '' }}</h3>
            <p data-lifecycle-detail-description>{{ $initial['description'] ?? '' }}</p>
            <div class="governance-lifecycle__service">
                <span>{{ $labels['support'] }}</span>
                <strong data-lifecycle-detail-service>{{ $initial['service'] ?? '' }}</strong>
            </div>
            <a
                class="corp-button corp-button--primary"
                data-lifecycle-detail-link
                href="{{ $initial['href'] ?? '#' }}"
            >{{ $section['linkLabel'] ?? '' }}</a>
        </aside>
    </div>
</div>
