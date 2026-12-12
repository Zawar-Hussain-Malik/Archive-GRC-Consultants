@props(['standards', 'categories', 'section' => []])

@php
    $positions = [
        ['x' => 7, 'y' => 7, 'path' => 'M 360 270 C 300 218, 230 145, 145 88'],
        ['x' => 39, 'y' => 1, 'path' => 'M 450 250 C 450 190, 450 125, 450 64'],
        ['x' => 72, 'y' => 8, 'path' => 'M 540 270 C 610 218, 680 150, 755 94'],
        ['x' => 78, 'y' => 34, 'path' => 'M 570 296 C 650 282, 725 255, 796 240'],
        ['x' => 72, 'y' => 69, 'path' => 'M 540 350 C 610 392, 680 435, 750 470'],
        ['x' => 39, 'y' => 83, 'path' => 'M 450 370 C 450 430, 450 500, 450 558'],
        ['x' => 8, 'y' => 75, 'path' => 'M 360 350 C 292 398, 225 450, 150 500'],
        ['x' => 1, 'y' => 51, 'path' => 'M 330 330 C 255 346, 180 360, 94 366'],
        ['x' => 1, 'y' => 27, 'path' => 'M 330 290 C 255 272, 180 235, 96 210'],
    ];
    $initial = $standards[0] ?? [];
    $labels = array_replace([
        'all' => 'All',
        'center' => 'Governance, Risk & Compliance',
        'mobileCenter' => 'Connected operating system',
        'selected' => 'Selected',
        'services' => 'Services provided',
    ], $section['labels'] ?? []);
@endphp

<div class="compliance-constellation" data-compliance-constellation data-motion-reveal>
    <div class="compliance-constellation__filters" role="toolbar" aria-label="Filter standards by category">
        <button class="constellation-filter is-active" type="button" data-constellation-filter="all" aria-pressed="true">{{ $labels['all'] }} <span>{{ count($standards) }}</span></button>
        @foreach ($categories as $slug => $label)
            @php
                $count = collect($standards)->filter(fn ($standard) => in_array($slug, $standard['categories'], true))->count();
            @endphp
            <button class="constellation-filter" type="button" data-constellation-filter="{{ $slug }}" aria-pressed="false">{{ $label }} <span>{{ $count }}</span></button>
        @endforeach
    </div>

    <div class="compliance-constellation__layout">
        <div class="compliance-constellation__stage" id="compliance-constellation-stage">
            <svg
                class="compliance-constellation__svg"
                viewBox="0 0 900 620"
                role="img"
                aria-labelledby="constellation-title constellation-description"
            >
                <title id="constellation-title">Compliance standards connected to Governance, Risk and Compliance</title>
                <desc id="constellation-description">Nine supported standards form a connected compliance ecosystem. Use the category filters and standard buttons to explore their purpose and related consulting services.</desc>

                <g class="compliance-constellation__paths" aria-hidden="true">
                    @foreach ($standards as $standard)
                        @php($position = $positions[$loop->index] ?? $positions[array_key_last($positions)])
                        <path
                            class="constellation-line {{ $loop->first ? 'is-active' : '' }}"
                            data-constellation-line="{{ $standard['id'] }}"
                            data-standard-categories="{{ implode(' ', $standard['categories']) }}"
                            d="{{ $position['path'] }}"
                            style="--constellation-order: {{ $loop->index }}"
                        />
                    @endforeach
                </g>

                <g class="compliance-constellation__center" aria-hidden="true">
                    <rect x="330" y="250" width="240" height="120" rx="4" />
                    <text x="450" y="315" text-anchor="middle">{{ $labels['center'] }}</text>
                </g>
            </svg>

            <div class="compliance-constellation__mobile-center" aria-hidden="true">
                <span>{{ $labels['mobileCenter'] }}</span>
                <strong>{{ $labels['center'] }}</strong>
            </div>

            <div class="compliance-constellation__nodes" aria-label="Supported standards">
                @foreach ($standards as $standard)
                    @php($position = $positions[$loop->index] ?? $positions[array_key_last($positions)])
                    <button
                        class="constellation-node {{ $loop->first ? 'is-active' : '' }}"
                        type="button"
                        data-standard-node
                        data-standard-id="{{ $standard['id'] }}"
                        data-standard-title="{{ $standard['title'] }}"
                        data-standard-purpose="{{ $standard['purpose'] }}"
                        data-standard-category="{{ $standard['categoryLabel'] }}"
                        data-standard-categories="{{ implode(' ', $standard['categories']) }}"
                        data-standard-services="{{ implode('|', $standard['services']) }}"
                        data-standard-href="{{ $standard['href'] }}"
                        aria-label="Explore {{ $standard['title'] }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        style="--node-x: {{ $position['x'] }}%; --node-y: {{ $position['y'] }}%; --constellation-order: {{ $loop->index }}"
                    >
                        <span class="constellation-node__index">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <strong>{{ $standard['short'] }}</strong>
                    <span class="constellation-node__status" aria-hidden="true">{{ $labels['selected'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <aside class="compliance-constellation__detail" aria-live="polite" aria-label="Selected standard details">
            <p class="home-kicker" data-standard-detail-category>{{ $initial['categoryLabel'] ?? '' }}</p>
            <h3 data-standard-detail-title>{{ $initial['title'] ?? '' }}</h3>
            <p data-standard-detail-purpose>{{ $initial['purpose'] ?? '' }}</p>
            <div class="constellation-detail__services">
                <span>{{ $labels['services'] }}</span>
                <ul data-standard-detail-services>
                    @foreach ($initial['services'] ?? [] as $service)
                        <li>{{ $service }}</li>
                    @endforeach
                </ul>
            </div>
            <a class="home-button home-button--primary" data-standard-detail-link href="{{ $initial['href'] ?? '#' }}">{{ $section['linkLabel'] ?? '' }}</a>
        </aside>
    </div>
</div>
