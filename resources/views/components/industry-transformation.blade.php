@props(['industries', 'section' => []])

@php
    $initial = $industries[0] ?? [];
    $labels = array_replace([
        'before' => 'Before',
        'after' => 'After',
        'change' => 'Structured change',
        'services' => 'Services used',
    ], $section['labels'] ?? []);
@endphp

<div class="industry-transformation" data-industry-transformation data-motion-reveal>
    <div class="industry-transformation__heading">
        <div><p class="corp-kicker">{{ $section['eyebrow'] ?? '' }}</p><h2>{{ $section['title'] ?? '' }}</h2></div>
        <p>{{ $section['intro'] ?? '' }}</p>
    </div>

    <div class="industry-transformation__layout">
        <div class="industry-transformation__selector" role="tablist" aria-label="Case-study sectors">
            @foreach ($industries as $industry)
                <button
                    class="industry-transformation__tab {{ $loop->first ? 'is-active' : '' }}"
                    type="button"
                    role="tab"
                    data-industry-tab
                    data-industry-title="{{ $industry['title'] }}"
                    data-industry-standard="{{ $industry['standard'] }}"
                    data-industry-summary="{{ $industry['summary'] }}"
                    data-industry-before="{{ implode('|', $industry['before']) }}"
                    data-industry-after="{{ implode('|', $industry['after']) }}"
                    data-industry-services="{{ implode('|', $industry['services']) }}"
                    data-industry-href="{{ $industry['href'] }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    tabindex="{{ $loop->first ? '0' : '-1' }}"
                    style="--motion-order: {{ $loop->index }}"
                >
                    <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                    <strong>{{ $industry['title'] }}</strong>
                    <small>{{ $industry['standard'] }}</small>
                </button>
            @endforeach
        </div>

        <article class="industry-transformation__detail" role="tabpanel" aria-live="polite">
            <header>
                <div><span data-industry-detail-standard>{{ $initial['standard'] ?? '' }}</span><h3 data-industry-detail-title>{{ $initial['title'] ?? '' }}</h3></div>
                <p data-industry-detail-summary>{{ $initial['summary'] ?? '' }}</p>
            </header>
            <div class="industry-transformation__comparison">
                <section aria-label="{{ $labels['before'] }}">
                    <span>{{ $labels['before'] }}</span>
                    <ul data-industry-detail-before>
                        @foreach ($initial['before'] ?? [] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </section>
                <div class="industry-transformation__arrow" aria-hidden="true"><span>&rarr;</span><small>{{ $labels['change'] }}</small></div>
                <section aria-label="{{ $labels['after'] }}">
                    <span>{{ $labels['after'] }}</span>
                    <ul data-industry-detail-after>
                        @foreach ($initial['after'] ?? [] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </section>
            </div>
            <footer>
                <div><span>{{ $labels['services'] }}</span><p data-industry-detail-services>{{ implode(' · ', $initial['services'] ?? []) }}</p></div>
                <a class="corp-button corp-button--primary" data-industry-detail-link href="{{ $initial['href'] ?? ($section['href'] ?? '#') }}">{{ $section['linkLabel'] ?? '' }}</a>
            </footer>
        </article>
    </div>
</div>
