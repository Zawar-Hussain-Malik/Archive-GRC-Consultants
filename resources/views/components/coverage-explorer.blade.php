@props(['standards', 'services', 'section' => []])

@php
    $standardY = [58, 144, 230, 316, 402];
    $serviceY = [38, 112, 186, 260, 334, 408];
    $initial = $standards[0] ?? [];
    $labels = array_replace([
        'frameworks' => 'Frameworks',
        'services' => 'Consulting services',
        'selectedFramework' => 'Selected framework',
    ], $section['labels'] ?? []);
@endphp

<div
    class="coverage-explorer"
    data-coverage-explorer
    data-selected-framework-label="{{ $labels['selectedFramework'] }}"
    data-selected-service-label="{{ $labels['selectedService'] ?? $labels['services'] }}"
    data-motion-reveal
>
    <div class="coverage-explorer__heading">
        <div>
            <p class="corp-kicker">{{ $section['eyebrow'] ?? '' }}</p>
            <h3>{{ $section['title'] ?? '' }}</h3>
        </div>
        <p>{{ $section['intro'] ?? '' }}</p>
    </div>

    <div class="coverage-explorer__map">
        <svg
            class="coverage-explorer__svg"
            viewBox="0 0 1000 460"
            preserveAspectRatio="none"
            role="img"
            aria-labelledby="coverage-title coverage-description"
        >
            <title id="coverage-title">Framework and consulting service relationships</title>
            <desc id="coverage-description">Five supported frameworks connect to the consulting services used to assess, implement, audit, prepare and maintain them.</desc>
            @foreach ($standards as $standardIndex => $standard)
                @foreach ($standard['services'] as $serviceId)
                    @php
                        $serviceIndex = collect($services)->search(fn ($service) => $service['id'] === $serviceId);
                        $standardPosition = $standardY[$standardIndex] ?? $standardY[array_key_last($standardY)];
                        $servicePosition = $serviceY[$serviceIndex === false ? 0 : $serviceIndex] ?? $serviceY[array_key_last($serviceY)];
                    @endphp
                    <path
                        class="coverage-explorer__line {{ $loop->parent->first ? 'is-active' : '' }}"
                        data-coverage-line
                        data-standard-id="{{ $standard['id'] }}"
                        data-service-id="{{ $serviceId }}"
                        d="M 305 {{ $standardPosition }} C 445 {{ $standardPosition }}, 555 {{ $servicePosition }}, 695 {{ $servicePosition }}"
                        style="--coverage-order: {{ $standardIndex }}"
                        aria-hidden="true"
                    />
                @endforeach
            @endforeach
        </svg>

        <div class="coverage-explorer__column coverage-explorer__column--standards" aria-label="Supported frameworks">
            <span class="coverage-explorer__column-label">{{ $labels['frameworks'] }}</span>
            @foreach ($standards as $standard)
                <button
                    class="coverage-explorer__item {{ $loop->first ? 'is-active' : '' }}"
                    type="button"
                    data-coverage-standard
                    data-coverage-id="{{ $standard['id'] }}"
                    data-coverage-title="{{ $standard['title'] }}"
                    data-coverage-description="{{ $standard['description'] }}"
                    data-coverage-relations="{{ implode(' ', $standard['services']) }}"
                    data-coverage-href="{{ $standard['href'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                ><span>{{ sprintf('%02d', $loop->iteration) }}</span><strong>{{ $standard['title'] }}</strong></button>
            @endforeach
        </div>

        <div class="coverage-explorer__column coverage-explorer__column--services" aria-label="Consulting services">
            <span class="coverage-explorer__column-label">{{ $labels['services'] }}</span>
            @foreach ($services as $service)
                <button
                    class="coverage-explorer__item"
                    type="button"
                    data-coverage-service
                    data-coverage-id="{{ $service['id'] }}"
                    data-coverage-title="{{ $service['title'] }}"
                    data-coverage-description="{{ $service['description'] }}"
                    data-coverage-href="{{ $service['href'] }}"
                    aria-pressed="false"
                ><span>{{ sprintf('%02d', $loop->iteration) }}</span><strong>{{ $service['title'] }}</strong></button>
            @endforeach
        </div>
    </div>

    <aside class="coverage-explorer__detail" aria-live="polite" aria-label="Selected coverage details">
        <div>
            <span data-coverage-detail-type>{{ $labels['selectedFramework'] }}</span>
            <h3 data-coverage-detail-title>{{ $initial['title'] ?? '' }}</h3>
            <p data-coverage-detail-description>{{ $initial['description'] ?? '' }}</p>
        </div>
        <a class="corp-button corp-button--primary" data-coverage-detail-link href="{{ $initial['href'] ?? ($section['href'] ?? '#') }}">{{ $section['linkLabel'] ?? '' }}</a>
    </aside>
</div>
