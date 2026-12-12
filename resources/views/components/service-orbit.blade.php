@props(['services', 'section' => []])

@php
    $positions = [
        ['x' => 40, 'y' => 38, 'width' => 220, 'height' => 78, 'path' => 'M 300 220 C 265 176, 225 132, 190 116'],
        ['x' => 460, 'y' => 38, 'width' => 220, 'height' => 78, 'path' => 'M 420 220 C 455 176, 495 132, 530 116'],
        ['x' => 15, 'y' => 221, 'width' => 220, 'height' => 78, 'path' => 'M 270 260 C 258 260, 246 260, 235 260'],
        ['x' => 485, 'y' => 221, 'width' => 220, 'height' => 78, 'path' => 'M 450 260 C 462 260, 474 260, 485 260'],
        ['x' => 40, 'y' => 404, 'width' => 220, 'height' => 78, 'path' => 'M 300 300 C 265 344, 225 388, 190 404'],
        ['x' => 460, 'y' => 404, 'width' => 220, 'height' => 78, 'path' => 'M 420 300 C 455 344, 495 388, 530 404'],
    ];
    $initial = $services[0] ?? [];
    $labels = array_replace([
        'center' => 'GRC Consulting',
        'mobileCenter' => 'Central capability',
        'detail' => 'Selected service',
    ], $section['labels'] ?? []);
@endphp

<div class="service-orbit" data-service-orbit data-motion-reveal>
    <div class="service-orbit__graph">
        <svg
            class="service-orbit__svg"
            viewBox="0 0 720 520"
            role="group"
            aria-labelledby="service-orbit-title service-orbit-description"
        >
            <title id="service-orbit-title">Connected GRC consulting services</title>
            <desc id="service-orbit-description">Six interactive service nodes connect to GRC Consulting. Focus or hover a node to read its description, or activate it to open the related service.</desc>

            <g class="service-orbit__connections" aria-hidden="true">
                @foreach ($services as $service)
                    <path
                        class="service-orbit__line {{ $loop->first ? 'is-active' : '' }}"
                        data-service-line="{{ $service['id'] }}"
                        d="{{ $positions[$loop->index]['path'] }}"
                        style="--orbit-order: {{ $loop->index }}"
                    />
                @endforeach
            </g>

            <g class="service-orbit__center" aria-label="GRC Consulting, central service">
                <rect x="270" y="210" width="180" height="100" rx="4" />
                <text x="360" y="265" text-anchor="middle">{{ $labels['center'] }}</text>
            </g>

            @foreach ($services as $service)
                @php
                    $position = $positions[$loop->index] ?? $positions[array_key_last($positions)];
                    $lines = $service['lines'] ?? [$service['title']];
                    $textY = count($lines) > 1 ? $position['y'] + 35 : $position['y'] + 46;
                @endphp
                <a
                    class="service-orbit__node {{ $loop->first ? 'is-active' : '' }}"
                    data-service-node
                    data-service-id="{{ $service['id'] }}"
                    data-service-index="{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', count($services)) }}"
                    data-service-title="{{ $service['title'] }}"
                    data-service-description="{{ $service['description'] }}"
                    data-service-href="{{ $service['href'] }}"
                    href="{{ $service['href'] }}"
                    aria-label="{{ $service['title'] }} — {{ $service['description'] }}"
                    tabindex="0"
                    style="--orbit-order: {{ $loop->index }}"
                >
                    <title>{{ $service['title'] }}</title>
                    <desc>{{ $service['description'] }}</desc>
                    <rect
                        class="service-orbit__node-shape"
                        x="{{ $position['x'] }}"
                        y="{{ $position['y'] }}"
                        width="{{ $position['width'] }}"
                        height="{{ $position['height'] }}"
                        rx="4"
                    />
                    <text class="service-orbit__node-index" x="{{ $position['x'] + 16 }}" y="{{ $position['y'] + 21 }}">{{ sprintf('%02d', $loop->iteration) }}</text>
                    <text class="service-orbit__node-label" x="{{ $position['x'] + ($position['width'] / 2) }}" y="{{ $textY }}" text-anchor="middle">
                        @foreach ($lines as $line)
                            <tspan x="{{ $position['x'] + ($position['width'] / 2) }}" dy="{{ $loop->first ? 0 : 20 }}">{{ $line }}</tspan>
                        @endforeach
                    </text>
                </a>
            @endforeach
        </svg>

        <div class="service-orbit__mobile" aria-label="Connected GRC consulting services">
            <div class="service-orbit__mobile-center">
                <span>{{ $labels['mobileCenter'] }}</span>
                <strong>{{ $labels['center'] }}</strong>
            </div>
            <div class="service-orbit__mobile-list">
                @foreach ($services as $service)
                    <a
                        class="service-orbit__mobile-node {{ $loop->first ? 'is-active' : '' }}"
                        data-service-node
                        data-service-id="{{ $service['id'] }}"
                        data-service-index="{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', count($services)) }}"
                        data-service-title="{{ $service['title'] }}"
                        data-service-description="{{ $service['description'] }}"
                        data-service-href="{{ $service['href'] }}"
                        href="{{ $service['href'] }}"
                        aria-label="{{ $service['title'] }} — {{ $service['description'] }}"
                        style="--orbit-order: {{ $loop->index }}"
                    >
                        <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                        <strong>{{ $service['title'] }}</strong>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <aside class="service-orbit__detail" aria-live="polite" aria-label="Selected service details">
        <p class="corp-kicker" data-service-detail-index>{{ $initial ? '01 / '.sprintf('%02d', count($services)) : '' }}</p>
        <h3 data-service-detail-title>{{ $initial['title'] ?? '' }}</h3>
        <p data-service-detail-description>{{ $initial['description'] ?? '' }}</p>
        <a class="corp-button corp-button--primary" data-service-detail-link href="{{ $initial['href'] ?? '#' }}">{{ $section['linkLabel'] ?? '' }}</a>
    </aside>
</div>
