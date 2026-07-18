@props(['levels'])

@php($initial = $levels[0] ?? [])

<div class="maturity-model" data-maturity-model data-motion-reveal>
    <div class="maturity-model__heading">
        <div><p class="corp-kicker">Security maturity model</p><h2>Understand where the operating system needs to mature next.</h2></div>
        <p>Use the progression to compare typical characteristics, common risk and the most useful next step.</p>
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
            <p class="corp-kicker" data-maturity-detail-index>Level 01 / {{ sprintf('%02d', count($levels)) }}</p>
            <h3 data-maturity-detail-title>{{ $initial['title'] ?? '' }}</h3>
        </header>
        <dl>
            <div><dt>Typical characteristics</dt><dd data-maturity-detail-characteristics>{{ $initial['characteristics'] ?? '' }}</dd></div>
            <div><dt>Common risk</dt><dd data-maturity-detail-risk>{{ $initial['risk'] ?? '' }}</dd></div>
            <div><dt>Recommended next step</dt><dd data-maturity-detail-next>{{ $initial['next'] ?? '' }}</dd></div>
            <div><dt>Relevant consulting support</dt><dd data-maturity-detail-service>{{ $initial['service'] ?? '' }}</dd></div>
        </dl>
        <a class="corp-button corp-button--primary" data-maturity-detail-link href="{{ $initial['href'] ?? '#' }}">Explore the next step</a>
    </article>
</div>
