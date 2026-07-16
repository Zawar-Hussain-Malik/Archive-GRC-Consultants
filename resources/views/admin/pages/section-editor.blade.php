@php
    $type = $section['type'] ?? 'richText';
    $background = data_get($section, 'background.color', $section['background_color'] ?? 'white');
    $isVisible = (bool) ($section['isVisible'] ?? false);

    $rows = function (array $items, int $minimum = 3): array {
        $items = array_values($items);
        $target = max(count($items) + 2, $minimum);

        while (count($items) < $target) {
            $items[] = [];
        }

        return $items;
    };
@endphp

<article class="page-section-editor" data-section-editor>
    <div class="page-section-editor__heading">
        <div>
            <strong>{{ $sectionTypes[$type] ?? 'Section' }}</strong>
            <small>{{ $section['title'] ?? 'New section' }}</small>
        </div>
        <label class="portal-checkbox">
            <input type="hidden" name="sections[{{ $index }}][_delete]" value="0">
            <input type="checkbox" name="sections[{{ $index }}][_delete]" value="1">
            <span>Remove</span>
        </label>
    </div>

    <div class="portal-form-grid">
        <label>
            <span>Section type</span>
            <select name="sections[{{ $index }}][type]" data-section-type>
                @foreach ($sectionTypes as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Sort order</span>
            <input type="number" name="sections[{{ $index }}][sort_order]" value="{{ old("sections.$index.sort_order", $index + 1) }}" min="1">
        </label>
        <label>
            <span>Section ID</span>
            <input name="sections[{{ $index }}][id]" value="{{ $section['id'] ?? '' }}">
        </label>
        <label>
            <span>Background</span>
            <select name="sections[{{ $index }}][background_color]">
                @foreach ($backgrounds as $value => $label)
                    <option value="{{ $value }}" @selected($background === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="portal-checkbox">
            <input type="hidden" name="sections[{{ $index }}][isVisible]" value="0">
            <input type="checkbox" name="sections[{{ $index }}][isVisible]" value="1" @checked($isVisible)>
            <span>Visible on page</span>
        </label>
    </div>

    <div class="page-editor-subpanel">
        <h3>Core content</h3>
        <div class="portal-form-grid">
            <label>
                <span>Eyebrow</span>
                <input name="sections[{{ $index }}][eyebrow]" value="{{ $section['eyebrow'] ?? '' }}">
            </label>
            <label>
                <span>Section title</span>
                <input name="sections[{{ $index }}][title]" value="{{ $section['title'] ?? '' }}">
            </label>
            <label data-section-fields="hero">
                <span>Hero subtitle</span>
                <textarea name="sections[{{ $index }}][subtitle]" rows="3">{{ $section['subtitle'] ?? '' }}</textarea>
            </label>
            <label data-section-fields="featureGrid,cardGrid,processTimeline,insightList">
                <span>Intro text</span>
                <textarea name="sections[{{ $index }}][intro]" rows="3">{{ $section['intro'] ?? '' }}</textarea>
            </label>
            <label class="is-wide" data-section-fields="hero,cta,contactForm">
                <span>Body text</span>
                <textarea name="sections[{{ $index }}][body]" rows="4">{{ $section['body'] ?? '' }}</textarea>
            </label>
            <label class="is-wide" data-section-fields="richText">
                <span>Rich text content</span>
                <textarea name="sections[{{ $index }}][html]" rows="8">{{ $section['html'] ?? '' }}</textarea>
            </label>
            <label data-section-fields="hero">
                <span>Image path</span>
                <input name="sections[{{ $index }}][image]" value="{{ $section['image'] ?? '' }}" placeholder="assets/images/example.png">
            </label>
            <label data-section-fields="hero">
                <span>Image alt text</span>
                <input name="sections[{{ $index }}][imageAlt]" value="{{ $section['imageAlt'] ?? '' }}">
            </label>
            <label data-section-fields="featureGrid">
                <span>Feature columns</span>
                <select name="sections[{{ $index }}][columns]">
                    @foreach ([2, 3, 4] as $columns)
                        <option value="{{ $columns }}" @selected((int) ($section['columns'] ?? 3) === $columns)>{{ $columns }}</option>
                    @endforeach
                </select>
            </label>
            <label data-section-fields="cardGrid">
                <span>Card style</span>
                <input name="sections[{{ $index }}][variant]" value="{{ $section['variant'] ?? 'boxed' }}">
            </label>
            <label data-section-fields="contactForm">
                <span>Submit button label</span>
                <input name="sections[{{ $index }}][submitLabel]" value="{{ $section['submitLabel'] ?? '' }}">
            </label>
        </div>
    </div>

    <div class="page-editor-subpanel" data-section-fields="hero,cta">
        <h3>Buttons</h3>
        @foreach ($rows($section['buttons'] ?? []) as $row => $button)
            <div class="page-item-grid page-item-grid--button">
                <input name="sections[{{ $index }}][buttons][{{ $row }}][label]" value="{{ $button['label'] ?? '' }}" placeholder="Button label">
                <input name="sections[{{ $index }}][buttons][{{ $row }}][href]" value="{{ $button['href'] ?? '' }}" placeholder="/contact">
                <select name="sections[{{ $index }}][buttons][{{ $row }}][style]">
                    @foreach ($buttonStyles as $value => $label)
                        <option value="{{ $value }}" @selected(($button['style'] ?? 'primary') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="hero">
        <h3>Hero stats</h3>
        @foreach ($rows($section['stats'] ?? []) as $row => $stat)
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][stats][{{ $row }}][value]" value="{{ $stat['value'] ?? '' }}" placeholder="Value">
                <input name="sections[{{ $index }}][stats][{{ $row }}][label]" value="{{ $stat['label'] ?? '' }}" placeholder="Label">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="featureGrid">
        <h3>Features</h3>
        @foreach ($rows($section['features'] ?? []) as $row => $feature)
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][features][{{ $row }}][title]" value="{{ $feature['title'] ?? '' }}" placeholder="Feature title">
                <input name="sections[{{ $index }}][features][{{ $row }}][description]" value="{{ $feature['description'] ?? '' }}" placeholder="Description">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="cardGrid">
        <h3>Cards</h3>
        @foreach ($rows($section['cards'] ?? []) as $row => $card)
            <div class="page-item-grid page-item-grid--cards">
                <input name="sections[{{ $index }}][cards][{{ $row }}][title]" value="{{ $card['title'] ?? '' }}" placeholder="Card title">
                <input name="sections[{{ $index }}][cards][{{ $row }}][description]" value="{{ $card['description'] ?? '' }}" placeholder="Description">
                <input name="sections[{{ $index }}][cards][{{ $row }}][href]" value="{{ $card['href'] ?? '' }}" placeholder="/optional-link">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="metricStrip">
        <h3>Metrics</h3>
        @foreach ($rows($section['metrics'] ?? []) as $row => $metric)
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][metrics][{{ $row }}][value]" value="{{ $metric['value'] ?? '' }}" placeholder="Value">
                <input name="sections[{{ $index }}][metrics][{{ $row }}][label]" value="{{ $metric['label'] ?? '' }}" placeholder="Label">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="processTimeline">
        <h3>Process steps</h3>
        @foreach ($rows($section['steps'] ?? []) as $row => $step)
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][steps][{{ $row }}][title]" value="{{ $step['title'] ?? '' }}" placeholder="Step title">
                <input name="sections[{{ $index }}][steps][{{ $row }}][description]" value="{{ $step['description'] ?? '' }}" placeholder="Description">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="insightList">
        <h3>Insights</h3>
        @foreach ($rows($section['items'] ?? $section['insights'] ?? []) as $row => $item)
            <div class="page-item-grid page-item-grid--insights">
                <input name="sections[{{ $index }}][insights][{{ $row }}][category]" value="{{ $item['category'] ?? '' }}" placeholder="Category">
                <input name="sections[{{ $index }}][insights][{{ $row }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Title">
                <input name="sections[{{ $index }}][insights][{{ $row }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description">
                <input name="sections[{{ $index }}][insights][{{ $row }}][href]" value="{{ $item['href'] ?? '' }}" placeholder="/insights/example">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="standardsInfographic,differenceWheel">
        <h3>Items</h3>
        @foreach ($rows($section['items'] ?? []) as $row => $item)
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][items][{{ $row }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Item title">
                <input name="sections[{{ $index }}][items][{{ $row }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="testimonialSlider">
        <h3>Testimonials</h3>
        @foreach ($rows($section['testimonials'] ?? []) as $row => $testimonial)
            <div class="page-item-grid page-item-grid--testimonials">
                <input name="sections[{{ $index }}][testimonials][{{ $row }}][quote]" value="{{ $testimonial['quote'] ?? '' }}" placeholder="Quote">
                <input name="sections[{{ $index }}][testimonials][{{ $row }}][name]" value="{{ $testimonial['name'] ?? '' }}" placeholder="Name">
                <input name="sections[{{ $index }}][testimonials][{{ $row }}][company]" value="{{ $testimonial['company'] ?? '' }}" placeholder="Company">
            </div>
        @endforeach
    </div>

    <div class="page-editor-subpanel" data-section-fields="faq">
        <h3>FAQ items</h3>
        @foreach ($rows($section['items'] ?? $section['faqs'] ?? []) as $row => $item)
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][faqs][{{ $row }}][question]" value="{{ $item['question'] ?? '' }}" placeholder="Question">
                <input name="sections[{{ $index }}][faqs][{{ $row }}][answer]" value="{{ $item['answer'] ?? '' }}" placeholder="Answer">
            </div>
        @endforeach
    </div>
</article>
