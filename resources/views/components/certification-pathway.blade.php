@props(['stages', 'section' => []])

@php
    $positions = [
        ['x' => 1, 'y' => 5],
        ['x' => 27, 'y' => 5],
        ['x' => 53, 'y' => 5],
        ['x' => 79, 'y' => 5],
        ['x' => 79, 'y' => 62],
        ['x' => 53, 'y' => 62],
        ['x' => 27, 'y' => 62],
        ['x' => 1, 'y' => 62],
    ];
    $initial = $stages[0] ?? [];
    $labels = array_replace([
        'milestone' => 'Milestone',
        'deliverable' => 'Typical deliverable',
        'milestoneOutcome' => 'Milestone outcome',
    ], $section['labels'] ?? []);
@endphp

<div class="certification-pathway" data-certification-pathway data-milestone-label="{{ $labels['milestone'] }}" data-motion-reveal>
    <div class="certification-pathway__heading">
        <div><p class="corp-kicker">{{ $section['eyebrow'] ?? '' }}</p><h2>{{ $section['title'] ?? '' }}</h2></div>
        <p>{{ $section['intro'] ?? '' }}</p>
    </div>

    <div class="certification-pathway__stage">
        <svg
            class="certification-pathway__svg"
            viewBox="0 0 1000 420"
            role="img"
            aria-labelledby="certification-pathway-title certification-pathway-description"
        >
            <title id="certification-pathway-title">Certification readiness pathway</title>
            <desc id="certification-pathway-description">Eight milestones connect scope, assessment, implementation, evidence, audit, management review, certification activity and continual improvement.</desc>
            <path class="certification-pathway__line" d="M 110 90 L 885 90 C 945 90, 945 330, 885 330 L 110 330" pathLength="100" aria-hidden="true" />
            <path class="certification-pathway__progress" d="M 110 90 L 885 90 C 945 90, 945 330, 885 330 L 110 330" pathLength="100" aria-hidden="true" />
        </svg>

        <ol class="certification-pathway__nodes" aria-label="Certification pathway milestones">
            @foreach ($stages as $stage)
                @php($position = $positions[$loop->index] ?? $positions[array_key_last($positions)])
                <li style="--pathway-x: {{ $position['x'] }}%; --pathway-y: {{ $position['y'] }}%; --pathway-order: {{ $loop->index }}">
                    <button
                        class="certification-pathway__node {{ $loop->first ? 'is-active' : '' }}"
                        type="button"
                        data-pathway-node
                        data-pathway-index="{{ sprintf('%02d', $loop->iteration) }} / {{ sprintf('%02d', count($stages)) }}"
                        data-pathway-title="{{ $stage['title'] }}"
                        data-pathway-description="{{ $stage['description'] }}"
                        data-pathway-deliverable="{{ $stage['deliverable'] }}"
                        data-pathway-outcome="{{ $stage['outcome'] }}"
                        data-pathway-progress="{{ count($stages) > 1 ? round(($loop->index / (count($stages) - 1)) * 100) : 100 }}"
                        aria-label="Explore milestone {{ $loop->iteration }}: {{ $stage['title'] }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    ><span>{{ sprintf('%02d', $loop->iteration) }}</span><strong>{{ $stage['title'] }}</strong></button>
                </li>
            @endforeach
        </ol>
    </div>

    <aside class="certification-pathway__detail" aria-live="polite" aria-label="Selected certification milestone details">
        <header><p class="corp-kicker" data-pathway-detail-index>{{ $labels['milestone'] }} 01 / {{ sprintf('%02d', count($stages)) }}</p><h3 data-pathway-detail-title>{{ $initial['title'] ?? '' }}</h3><p data-pathway-detail-description>{{ $initial['description'] ?? '' }}</p></header>
        <dl>
            <div><dt>{{ $labels['deliverable'] }}</dt><dd data-pathway-detail-deliverable>{{ $initial['deliverable'] ?? '' }}</dd></div>
            <div><dt>{{ $labels['milestoneOutcome'] }}</dt><dd data-pathway-detail-outcome>{{ $initial['outcome'] ?? '' }}</dd></div>
        </dl>
        <a class="corp-button corp-button--primary" href="{{ $section['href'] ?? '#' }}">{{ $section['linkLabel'] ?? '' }}</a>
    </aside>
</div>
