@props(['industries'])

@php($initial = $industries[0] ?? [])

<div class="industry-transformation" data-industry-transformation data-motion-reveal>
    <div class="industry-transformation__heading">
        <div><p class="corp-kicker">Industry transformation explorer</p><h2>See how practical GRC work changes the operating picture.</h2></div>
        <p>These anonymised project patterns use only sectors and outcomes already represented in our published case studies.</p>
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
                <section aria-label="Before consulting support">
                    <span>Before</span>
                    <ul data-industry-detail-before>
                        @foreach ($initial['before'] ?? [] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </section>
                <div class="industry-transformation__arrow" aria-hidden="true"><span>&rarr;</span><small>Structured change</small></div>
                <section aria-label="After consulting support">
                    <span>After</span>
                    <ul data-industry-detail-after>
                        @foreach ($initial['after'] ?? [] as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </section>
            </div>
            <footer>
                <div><span>Services used</span><p data-industry-detail-services>{{ implode(' · ', $initial['services'] ?? []) }}</p></div>
                <a class="corp-button corp-button--primary" data-industry-detail-link href="{{ $initial['href'] ?? '#' }}">Read the case study</a>
            </footer>
        </article>
    </div>
</div>
