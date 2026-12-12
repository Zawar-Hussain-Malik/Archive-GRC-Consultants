@php
    $type = $section['type'] ?? 'richText';
    $background = data_get($section, 'background.color', 'white');
    $class = 'section section--'.$background.' section-type-'.$type;
    $buttons = $section['buttons'] ?? [];
@endphp

<section class="{{ $class }}" id="{{ $section['id'] ?? \Illuminate\Support\Str::slug($section['title'] ?? $type) }}" data-reveal>
    <div class="container">
        @switch($type)
            @case('hero')
                <div @class(['hero-grid', 'hero-grid--solo' => empty($section['image'])])>
                    <div class="hero-copy">
                        @if (!empty($section['eyebrow']))
                            <p class="eyebrow">{{ $section['eyebrow'] }}</p>
                        @endif
                        <h1 class="hero-title">{{ $section['title'] ?? $page->title }}</h1>
                        @if (!empty($section['subtitle']))
                            <p class="section-intro">{{ $section['subtitle'] }}</p>
                        @endif
                        @if (!empty($section['body']))
                            <p class="hero-body">{{ $section['body'] }}</p>
                        @endif
                        @include('site.sections.buttons', ['buttons' => $buttons])
                    </div>
                    @if (!empty($section['image']))
                        <figure class="hero-visual" aria-label="{{ $section['imageAlt'] ?? 'ISO consulting workspace' }}">
                            <img src="{{ asset($section['image']) }}" alt="{{ $section['imageAlt'] ?? '' }}">
                            @if (!empty($section['stats']))
                                <figcaption>
                                    @foreach ($section['stats'] as $stat)
                                        <span>
                                            <strong>{{ $stat['value'] ?? '' }}</strong>
                                            {{ $stat['label'] ?? '' }}
                                        </span>
                                    @endforeach
                                </figcaption>
                            @endif
                        </figure>
                    @endif
                </div>
                @break

            @case('richText')
                <div class="rich-text">
                    @if (!empty($section['eyebrow']))
                        <p class="eyebrow">{{ $section['eyebrow'] }}</p>
                    @endif
                    @if (!empty($section['title']) && empty($suppressTitle))
                        <h2 class="section-title">{{ $section['title'] }}</h2>
                    @endif
                    <div class="prose">{!! $section['html'] ?? '' !!}</div>
                </div>
                @break

            @case('featureGrid')
                <div class="section-heading">
                    @if (!empty($section['eyebrow']))
                        <p class="eyebrow">{{ $section['eyebrow'] }}</p>
                    @endif
                    <h2 class="section-title">{{ $section['title'] ?? '' }}</h2>
                    @if (!empty($section['intro']))
                        <p class="section-intro">{{ $section['intro'] }}</p>
                    @endif
                </div>
                <div class="feature-grid feature-grid--{{ $section['columns'] ?? 3 }}">
                    @foreach ($section['features'] ?? [] as $feature)
                        <article class="feature-card">
                            <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ $feature['title'] ?? '' }}</h3>
                            <p>{{ $feature['description'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('cardGrid')
                <div class="section-heading">
                    @if (!empty($section['eyebrow']))
                        <p class="eyebrow">{{ $section['eyebrow'] }}</p>
                    @endif
                    <h2 class="section-title">{{ $section['title'] ?? '' }}</h2>
                    @if (!empty($section['intro']))
                        <p class="section-intro">{{ $section['intro'] }}</p>
                    @endif
                </div>
                <div class="card-grid card-grid--{{ $section['variant'] ?? 'boxed' }}">
                    @foreach ($section['cards'] ?? [] as $card)
                        <article class="content-card">
                            <h3>{{ $card['title'] ?? '' }}</h3>
                            <p>{{ $card['description'] ?? '' }}</p>
                            @if (!empty($card['href']))
                                <a href="{{ $card['href'] }}">{{ $card['linkLabel'] ?? 'Learn more' }}</a>
                            @endif
                        </article>
                    @endforeach
                </div>
                @break

            @case('metricStrip')
                <div class="metric-strip">
                    @foreach ($section['metrics'] ?? [] as $metric)
                        <article>
                            <strong>{{ $metric['value'] ?? '' }}</strong>
                            <span>{{ $metric['label'] ?? '' }}</span>
                        </article>
                    @endforeach
                </div>
                @break

            @case('processTimeline')
                <div class="section-heading section-heading--center">
                    @if (!empty($section['eyebrow']))
                        <p class="eyebrow">{{ $section['eyebrow'] }}</p>
                    @endif
                    <h2 class="section-title">{{ $section['title'] ?? '' }}</h2>
                    @if (!empty($section['intro']))
                        <p class="section-intro">{{ $section['intro'] }}</p>
                    @endif
                </div>
                <div class="process-timeline">
                    @foreach ($section['steps'] ?? [] as $step)
                        <article>
                            <span>{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ $step['title'] ?? '' }}</h3>
                            <p>{{ $step['description'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('insightList')
                <div class="section-heading">
                    @if (!empty($section['eyebrow']))
                        <p class="eyebrow">{{ $section['eyebrow'] }}</p>
                    @endif
                    <h2 class="section-title">{{ $section['title'] ?? '' }}</h2>
                    @if (!empty($section['intro']))
                        <p class="section-intro">{{ $section['intro'] }}</p>
                    @endif
                </div>
                <div class="insight-list">
                    @foreach ($section['items'] ?? [] as $item)
                        <article>
                            <span>{{ $item['category'] ?? 'Insight' }}</span>
                            <h3>{{ $item['title'] ?? '' }}</h3>
                            <p>{{ $item['description'] ?? '' }}</p>
                            @if (!empty($item['href']))
                                <a href="{{ $item['href'] }}">{{ $item['linkLabel'] ?? 'Read note' }}</a>
                            @endif
                        </article>
                    @endforeach
                </div>
                @break

            @case('standardsInfographic')
                <div class="section-heading section-heading--center">
                    <h2 class="section-title">{{ $section['title'] ?? 'Standards' }}</h2>
                </div>
                <div class="standard-wheel">
                    @foreach ($section['items'] ?? [] as $item)
                        <article class="standard-node standard-node--blue">
                            <h3>{{ $item['title'] ?? '' }}</h3>
                            <p>{{ $item['description'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('differenceWheel')
                <div class="section-heading section-heading--center">
                    <h2 class="section-title">{{ $section['title'] ?? '' }}</h2>
                </div>
                <div class="difference-grid">
                    @foreach ($section['items'] ?? [] as $item)
                        <article>
                            <h3>{{ $item['title'] ?? '' }}</h3>
                            <p>{{ $item['description'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
                @break

            @case('testimonialSlider')
                <div class="section-heading section-heading--center">
                    <h2 class="section-title">{{ $section['title'] ?? 'Testimonials' }}</h2>
                </div>
                <div class="testimonial-grid">
                    @foreach ($section['testimonials'] ?? [] as $testimonial)
                        <blockquote>
                            <p>{{ $testimonial['quote'] ?? '' }}</p>
                            <cite>{{ $testimonial['name'] ?? '' }} @if(!empty($testimonial['company'])) - {{ $testimonial['company'] }} @endif</cite>
                        </blockquote>
                    @endforeach
                </div>
                @break

            @case('faq')
                <div class="section-heading">
                    <h2 class="section-title">{{ $section['title'] ?? 'FAQ' }}</h2>
                </div>
                <div class="faq-list">
                    @foreach ($section['items'] ?? [] as $item)
                        <details>
                            <summary>{{ $item['question'] ?? '' }}</summary>
                            <p>{{ $item['answer'] ?? '' }}</p>
                        </details>
                    @endforeach
                </div>
                @break

            @case('cta')
                <div class="cta-band">
                    <h2>{{ $section['title'] ?? '' }}</h2>
                    @if (!empty($section['body']))
                        <p>{{ $section['body'] }}</p>
                    @endif
                    @include('site.sections.buttons', ['buttons' => $buttons])
                </div>
                @break

            @case('contactForm')
                @php
                    $frameworkOptions = \App\Models\Enquiry::frameworkOptions();
                    $serviceOptions = \App\Models\Enquiry::serviceOptions();
                    $companySizeOptions = \App\Models\Enquiry::COMPANY_SIZE_OPTIONS;
                    $complianceStateOptions = \App\Models\Enquiry::COMPLIANCE_STATE_OPTIONS;
                    $needDriverOptions = \App\Models\Enquiry::NEED_DRIVER_OPTIONS;
                    $formLabels = array_replace([
                        'eyebrow' => 'Contact', 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone',
                        'company' => 'Company', 'framework' => 'Framework', 'service' => 'Service',
                        'companySize' => 'Company size', 'complianceState' => 'Current compliance state',
                        'needDriver' => "What's driving the need?", 'message' => 'Message',
                        'frameworkPlaceholder' => 'Select framework', 'servicePlaceholder' => 'Select service',
                        'companySizePlaceholder' => 'Select company size', 'complianceStatePlaceholder' => 'Select current state',
                        'needDriverPlaceholder' => 'Select driver',
                    ], $section['formLabels'] ?? []);
                @endphp
                <div class="contact-section">
                    <div>
                        <p class="eyebrow">{{ $formLabels['eyebrow'] }}</p>
                        <h2 class="section-title">{{ $section['title'] ?? 'Get in touch' }}</h2>
                        @if (!empty($section['body']))
                            <p class="section-intro">{{ $section['body'] }}</p>
                        @endif
                    </div>
                    <form class="contact-form" method="POST" action="{{ route('site.enquiries.store') }}">
                        @csrf
                        <input type="hidden" name="source_page" value="{{ $page->slug }}">
                        <label>
                            <span>{{ $formLabels['name'] }}</span>
                            <input name="name" value="{{ old('name') }}" required>
                        </label>
                        <label>
                            <span>{{ $formLabels['email'] }}</span>
                            <input type="email" name="email" value="{{ old('email') }}" required>
                        </label>
                        <label>
                            <span>{{ $formLabels['phone'] }}</span>
                            <input name="phone" value="{{ old('phone') }}">
                        </label>
                        <label>
                            <span>{{ $formLabels['company'] }}</span>
                            <input name="company" value="{{ old('company') }}">
                        </label>
                        <label>
                            <span>{{ $formLabels['framework'] }}</span>
                            <select name="framework">
                                <option value="">{{ $formLabels['frameworkPlaceholder'] }}</option>
                                @foreach ($frameworkOptions as $framework)
                                    <option value="{{ $framework }}" @selected(old('framework') === $framework)>{{ $framework }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>{{ $formLabels['service'] }}</span>
                            <select name="service">
                                <option value="">{{ $formLabels['servicePlaceholder'] }}</option>
                                @foreach ($serviceOptions as $service)
                                    <option value="{{ $service }}" @selected(old('service') === $service)>{{ $service }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>{{ $formLabels['companySize'] }}</span>
                            <select name="company_size">
                                <option value="">{{ $formLabels['companySizePlaceholder'] }}</option>
                                @foreach ($companySizeOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('company_size') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>{{ $formLabels['complianceState'] }}</span>
                            <select name="current_compliance_state">
                                <option value="">{{ $formLabels['complianceStatePlaceholder'] }}</option>
                                @foreach ($complianceStateOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('current_compliance_state') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span>{{ $formLabels['needDriver'] }}</span>
                            <select name="need_driver">
                                <option value="">{{ $formLabels['needDriverPlaceholder'] }}</option>
                                @foreach ($needDriverOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('need_driver') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="is-wide">
                            <span>{{ $formLabels['message'] }}</span>
                            <textarea name="message" rows="5" required>{{ old('message') }}</textarea>
                        </label>
                        <button class="button button--primary" type="submit">{{ $section['submitLabel'] ?? 'Send enquiry' }}</button>
                    </form>
                </div>
                @break

            @default
                <div class="rich-text">
                    <h2 class="section-title">{{ $section['title'] ?? 'Content' }}</h2>
                    <p>{{ $section['body'] ?? '' }}</p>
                </div>
        @endswitch
    </div>
</section>
