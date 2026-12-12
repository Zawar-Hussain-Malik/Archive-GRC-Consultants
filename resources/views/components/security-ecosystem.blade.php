@props(['capabilities', 'outcomes' => [], 'section' => []])

@php
    $positions = [
        ['x' => 35, 'y' => 2, 'path' => 'M 310 188 C 310 148, 310 116, 310 83'],
        ['x' => 1, 'y' => 35, 'path' => 'M 238 220 C 196 220, 160 220, 120 220'],
        ['x' => 69, 'y' => 35, 'path' => 'M 382 220 C 424 220, 460 220, 500 220'],
        ['x' => 35, 'y' => 69, 'path' => 'M 310 252 C 310 292, 310 324, 310 357'],
    ];
    $initial = $capabilities[0] ?? [];
    $labels = array_replace([
        'center' => 'Your Organisation',
        'mobileCenter' => 'Connected operating system',
        'detail' => 'Connected capability',
        'outcomes' => 'Engagement outcomes',
    ], $section['labels'] ?? []);
@endphp

<aside class="security-ecosystem" data-security-ecosystem data-motion-reveal aria-label="Security ecosystem">
    <div class="security-ecosystem__stage">
        <svg
            class="security-ecosystem__svg"
            viewBox="0 0 620 440"
            role="img"
            aria-labelledby="security-ecosystem-title security-ecosystem-description"
        >
            <title id="security-ecosystem-title">Security ecosystem around your organisation</title>
            <desc id="security-ecosystem-description">Governance, risk management, compliance and information security connect around your organisation.</desc>
            @foreach ($capabilities as $capability)
                <path
                    class="security-ecosystem__line {{ $loop->first ? 'is-active' : '' }}"
                    data-ecosystem-line="{{ $capability['id'] }}"
                    d="{{ $positions[$loop->index]['path'] }}"
                    style="--ecosystem-order: {{ $loop->index }}"
                    aria-hidden="true"
                />
            @endforeach
            <g class="security-ecosystem__center" aria-hidden="true">
                <rect x="238" y="188" width="144" height="64" rx="4" />
                <text x="310" y="226" text-anchor="middle">{{ $labels['center'] }}</text>
            </g>
        </svg>

        <div class="security-ecosystem__mobile-center" aria-hidden="true">
            <span>{{ $labels['mobileCenter'] }}</span>
            <strong>{{ $labels['center'] }}</strong>
        </div>

        <div class="security-ecosystem__nodes" aria-label="Connected security capabilities">
            @foreach ($capabilities as $capability)
                @php($position = $positions[$loop->index] ?? $positions[array_key_last($positions)])
                <button
                    class="security-ecosystem__node {{ $loop->first ? 'is-active' : '' }}"
                    type="button"
                    data-ecosystem-node
                    data-ecosystem-id="{{ $capability['id'] }}"
                    data-ecosystem-title="{{ $capability['title'] }}"
                    data-ecosystem-description="{{ $capability['description'] }}"
                    aria-label="Explore {{ $capability['title'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    style="--ecosystem-x: {{ $position['x'] }}%; --ecosystem-y: {{ $position['y'] }}%; --ecosystem-order: {{ $loop->index }}"
                >
                    <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                    <strong>{{ $capability['title'] }}</strong>
                </button>
            @endforeach
        </div>
    </div>

    <div class="security-ecosystem__detail" aria-live="polite">
        <span data-ecosystem-detail-label>{{ $labels['detail'] }}</span>
        <strong data-ecosystem-detail-title>{{ $initial['title'] ?? '' }}</strong>
        <p data-ecosystem-detail-description>{{ $initial['description'] ?? '' }}</p>
    </div>

    @if ($outcomes)
        <div class="security-ecosystem__outcomes" aria-label="{{ $labels['outcomes'] }}">
            @foreach ($outcomes as $outcome)
                <span>
                    <b>{{ sprintf('%02d', $loop->iteration) }}</b>
                    <strong>{{ is_array($outcome) ? $outcome['title'] : $outcome }}</strong>
                    @if (is_array($outcome) && !empty($outcome['detail']))
                        <small>{{ $outcome['detail'] }}</small>
                    @endif
                </span>
            @endforeach
        </div>
    @endif
</aside>
