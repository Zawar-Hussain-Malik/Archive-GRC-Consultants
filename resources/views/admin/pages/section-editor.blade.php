@php
    $type = $section['type'] ?? 'richText';
    $background = data_get($section, 'background.color', $section['background_color'] ?? 'white');
    $isVisible = (bool) ($section['isVisible'] ?? false);
    $displayOrder = is_numeric($index) ? ((int) $index + 1) : 1;
    $premiumTypes = 'securityEcosystem,trustStrip,featureShowcase,frameworkConstellation,resultStory,serviceOrbit,serviceDecision,governanceLifecycle,frameworkSelector,coverageExplorer,maturityModel,industryTransformation,certificationPathway';
    $listValue = fn ($value): string => is_array($value) ? implode("\n", $value) : (string) ($value ?? '');

    // Filter out empty items instead of padding with empty rows
    $cleanItems = fn (array $items): array => array_values(array_filter($items, fn ($item) => is_array($item) && array_filter($item, fn ($v) => is_string($v) ? trim($v) !== '' : !empty($v))));

    // Contextual field mapping for interactive items — only show relevant fields per section type
    $interactiveFields = match ($type) {
        'securityEcosystem' => ['id', 'title', 'description', 'categoryLabel', 'categories'],
        'trustStrip' => ['title', 'description'],
        'featureShowcase' => ['id', 'title', 'short', 'description', 'href', 'linkLabel'],
        'frameworkConstellation' => ['id', 'slug', 'title', 'description', 'purpose', 'categoryLabel', 'categories', 'services', 'href'],
        'resultStory' => ['title', 'description', 'before', 'after', 'deliverable'],
        'serviceOrbit' => ['id', 'title', 'short', 'description', 'href'],
        'serviceDecision' => ['title', 'short', 'sentence', 'meta', 'description', 'outputs', 'href'],
        'governanceLifecycle' => ['id', 'title', 'description', 'service', 'href'],
        'frameworkSelector' => ['slug', 'title', 'meta', 'description', 'outputs', 'href'],
        'coverageExplorer' => ['id', 'title', 'description', 'relations', 'href'],
        'maturityModel' => ['title', 'description', 'characteristics', 'risk', 'next', 'service', 'href'],
        'industryTransformation' => ['title', 'standard', 'description', 'before', 'after', 'services', 'href', 'linkLabel'],
        'certificationPathway' => ['title', 'description', 'deliverable', 'outcome'],
        'processTimeline' => ['title', 'description', 'outcome', 'service', 'href'],
        default => ['id', 'slug', 'title', 'short', 'description', 'body', 'meta', 'detail', 'purpose', 'categoryLabel', 'categories', 'services', 'outputs', 'relations', 'outcome', 'characteristics', 'risk', 'next', 'service', 'standard', 'before', 'after', 'deliverable', 'href', 'linkLabel'],
    };
@endphp

<details class="page-section-editor" data-section-editor @if($open ?? false) open @endif>
    <summary class="page-section-editor__heading">
        <div>
            <span class="page-section-editor__order">{{ str_pad((string) $displayOrder, 2, '0', STR_PAD_LEFT) }}</span>
            <span>
                <strong data-section-summary-type>{{ $sectionTypes[$type] ?? 'Section' }}</strong>
                <small data-section-summary-title>{{ ($section['title'] ?? '') ?: 'Untitled section' }}</small>
            </span>
        </div>
        <span class="page-section-editor__state">{{ $isVisible ? 'Visible' : 'Hidden' }}</span>
    </summary>

    <div class="page-section-editor__body">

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
            <input type="number" name="sections[{{ $index }}][sort_order]" value="{{ old("sections.$index.sort_order", $displayOrder) }}" min="1">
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
        <label class="portal-checkbox portal-checkbox--danger">
            <input type="hidden" name="sections[{{ $index }}][_delete]" value="0">
            <input type="checkbox" name="sections[{{ $index }}][_delete]" value="1">
            <span>Remove this section when saved</span>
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
            <label class="is-wide" data-section-fields="{{ $premiumTypes }}">
                <span>Supporting note</span>
                <textarea name="sections[{{ $index }}][note]" rows="2">{{ $section['note'] ?? '' }}</textarea>
            </label>
            <label class="is-wide" data-section-fields="resultStory">
                <span>Quotation</span>
                <textarea name="sections[{{ $index }}][quote]" rows="3">{{ $section['quote'] ?? '' }}</textarea>
            </label>
            <label data-section-fields="{{ $premiumTypes }}">
                <span>Link label</span>
                <input name="sections[{{ $index }}][linkLabel]" value="{{ $section['linkLabel'] ?? '' }}">
            </label>
            <label data-section-fields="{{ $premiumTypes }}">
                <span>Link destination</span>
                <input name="sections[{{ $index }}][href]" value="{{ $section['href'] ?? '' }}" placeholder="/contact-us">
            </label>
        </div>
    </div>

    {{-- Interactive items (premium + processTimeline) — contextual fields --}}
    <div class="page-editor-subpanel" data-section-fields="{{ $premiumTypes }},processTimeline">
        <h3>Interactive items</h3>
        <p>Each item controls one node, stage, card, framework or result in this section.</p>
        <div data-repeater="items">
            @foreach ($cleanItems($section['items'] ?? []) as $row => $item)
                <details class="client-inline-editor">
                    <summary>{{ ($item['title'] ?? '') ?: 'Item '.($row + 1) }} <button type="button" class="repeater-remove-btn" data-remove-item title="Remove this item">×</button></summary>
                    <div class="portal-form-grid">
                        @if (in_array('id', $interactiveFields))<label><span>Internal ID</span><input name="sections[{{ $index }}][items][{{ $row }}][id]" value="{{ $item['id'] ?? '' }}"></label>@endif
                        @if (in_array('slug', $interactiveFields))<label><span>Slug</span><input name="sections[{{ $index }}][items][{{ $row }}][slug]" value="{{ $item['slug'] ?? '' }}"></label>@endif
                        @if (in_array('title', $interactiveFields))<label><span>Title</span><input name="sections[{{ $index }}][items][{{ $row }}][title]" value="{{ $item['title'] ?? '' }}"></label>@endif
                        @if (in_array('short', $interactiveFields))<label><span>Short label</span><input name="sections[{{ $index }}][items][{{ $row }}][short]" value="{{ $item['short'] ?? '' }}"></label>@endif
                        @if (in_array('sentence', $interactiveFields))<label><span>Decision sentence</span><input name="sections[{{ $index }}][items][{{ $row }}][sentence]" value="{{ $item['sentence'] ?? '' }}"></label>@endif
                        @if (in_array('description', $interactiveFields))<label class="is-wide"><span>Description</span><textarea name="sections[{{ $index }}][items][{{ $row }}][description]" rows="2">{{ $item['description'] ?? '' }}</textarea></label>@endif
                        @if (in_array('body', $interactiveFields))<label class="is-wide"><span>Body / summary</span><textarea name="sections[{{ $index }}][items][{{ $row }}][body]" rows="2">{{ $item['body'] ?? '' }}</textarea></label>@endif
                        @if (in_array('meta', $interactiveFields))<label><span>Meta / standard</span><input name="sections[{{ $index }}][items][{{ $row }}][meta]" value="{{ $item['meta'] ?? '' }}"></label>@endif
                        @if (in_array('detail', $interactiveFields))<label><span>Detail</span><input name="sections[{{ $index }}][items][{{ $row }}][detail]" value="{{ $item['detail'] ?? '' }}"></label>@endif
                        @if (in_array('purpose', $interactiveFields))<label class="is-wide"><span>Purpose</span><textarea name="sections[{{ $index }}][items][{{ $row }}][purpose]" rows="2">{{ $item['purpose'] ?? '' }}</textarea></label>@endif
                        @if (in_array('categoryLabel', $interactiveFields))<label><span>Category label</span><input name="sections[{{ $index }}][items][{{ $row }}][categoryLabel]" value="{{ $item['categoryLabel'] ?? '' }}"></label>@endif
                        @if (in_array('categories', $interactiveFields))<label><span>Categories</span><textarea name="sections[{{ $index }}][items][{{ $row }}][categories]" rows="2" placeholder="One per line">{{ $listValue($item['categories'] ?? '') }}</textarea></label>@endif
                        @if (in_array('services', $interactiveFields))<label><span>Services</span><textarea name="sections[{{ $index }}][items][{{ $row }}][services]" rows="3" placeholder="One per line">{{ $listValue($item['services'] ?? '') }}</textarea></label>@endif
                        @if (in_array('outputs', $interactiveFields))<label><span>Outputs</span><textarea name="sections[{{ $index }}][items][{{ $row }}][outputs]" rows="3" placeholder="One per line">{{ $listValue($item['outputs'] ?? '') }}</textarea></label>@endif
                        @if (in_array('relations', $interactiveFields))<label><span>Relations</span><textarea name="sections[{{ $index }}][items][{{ $row }}][relations]" rows="3" placeholder="Related IDs, one per line">{{ $listValue($item['relations'] ?? '') }}</textarea></label>@endif
                        @if (in_array('outcome', $interactiveFields))<label class="is-wide"><span>Outcome</span><textarea name="sections[{{ $index }}][items][{{ $row }}][outcome]" rows="2">{{ $item['outcome'] ?? '' }}</textarea></label>@endif
                        @if (in_array('characteristics', $interactiveFields))<label class="is-wide"><span>Characteristics</span><textarea name="sections[{{ $index }}][items][{{ $row }}][characteristics]" rows="2">{{ $item['characteristics'] ?? '' }}</textarea></label>@endif
                        @if (in_array('risk', $interactiveFields))<label class="is-wide"><span>Risk</span><textarea name="sections[{{ $index }}][items][{{ $row }}][risk]" rows="2">{{ $item['risk'] ?? '' }}</textarea></label>@endif
                        @if (in_array('next', $interactiveFields))<label class="is-wide"><span>Recommended next step</span><textarea name="sections[{{ $index }}][items][{{ $row }}][next]" rows="2">{{ $item['next'] ?? '' }}</textarea></label>@endif
                        @if (in_array('service', $interactiveFields))<label><span>Related service</span><input name="sections[{{ $index }}][items][{{ $row }}][service]" value="{{ $item['service'] ?? '' }}"></label>@endif
                        @if (in_array('standard', $interactiveFields))<label><span>Standard</span><input name="sections[{{ $index }}][items][{{ $row }}][standard]" value="{{ $item['standard'] ?? '' }}"></label>@endif
                        @if (in_array('before', $interactiveFields))<label><span>Before</span><textarea name="sections[{{ $index }}][items][{{ $row }}][before]" rows="3" placeholder="One per line">{{ $listValue($item['before'] ?? '') }}</textarea></label>@endif
                        @if (in_array('after', $interactiveFields))<label><span>After</span><textarea name="sections[{{ $index }}][items][{{ $row }}][after]" rows="3" placeholder="One per line">{{ $listValue($item['after'] ?? '') }}</textarea></label>@endif
                        @if (in_array('deliverable', $interactiveFields))<label class="is-wide"><span>Deliverable</span><textarea name="sections[{{ $index }}][items][{{ $row }}][deliverable]" rows="2">{{ $item['deliverable'] ?? '' }}</textarea></label>@endif
                        @if (in_array('href', $interactiveFields))<label><span>Link destination</span><input name="sections[{{ $index }}][items][{{ $row }}][href]" value="{{ $item['href'] ?? '' }}"></label>@endif
                        @if (in_array('linkLabel', $interactiveFields))<label><span>Link label</span><input name="sections[{{ $index }}][items][{{ $row }}][linkLabel]" value="{{ $item['linkLabel'] ?? '' }}"></label>@endif
                    </div>
                </details>
            @endforeach
        </div>
        <template data-item-template="items">
            <details class="client-inline-editor" open>
                <summary>New item <button type="button" class="repeater-remove-btn" data-remove-item title="Remove this item">×</button></summary>
                <div class="portal-form-grid">
                    <label><span>Title</span><input name="sections[{{ $index }}][items][__ITEM_INDEX__][title]" value=""></label>
                    <label class="is-wide"><span>Description</span><textarea name="sections[{{ $index }}][items][__ITEM_INDEX__][description]" rows="2"></textarea></label>
                    <label><span>Short label</span><input name="sections[{{ $index }}][items][__ITEM_INDEX__][short]" value=""></label>
                    <label><span>Internal ID</span><input name="sections[{{ $index }}][items][__ITEM_INDEX__][id]" value=""></label>
                    <label><span>Slug</span><input name="sections[{{ $index }}][items][__ITEM_INDEX__][slug]" value=""></label>
                    <label class="is-wide"><span>Body / summary</span><textarea name="sections[{{ $index }}][items][__ITEM_INDEX__][body]" rows="2"></textarea></label>
                    <label><span>Meta / standard</span><input name="sections[{{ $index }}][items][__ITEM_INDEX__][meta]" value=""></label>
                    <label><span>Link destination</span><input name="sections[{{ $index }}][items][__ITEM_INDEX__][href]" value=""></label>
                </div>
            </details>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="items">+ Add item</button>
    </div>

    {{-- Related items --}}
    <div class="page-editor-subpanel" data-section-fields="securityEcosystem,frameworkSelector,coverageExplorer">
        <h3>Related items</h3>
        <p>Secondary outcomes, approach stages or consulting services connected to the main items.</p>
        <div data-repeater="relatedItems">
            @foreach ($cleanItems($section['relatedItems'] ?? []) as $row => $item)
                <div class="page-item-grid page-item-grid--links">
                    <input name="sections[{{ $index }}][relatedItems][{{ $row }}][id]" value="{{ $item['id'] ?? '' }}" placeholder="Internal ID">
                    <input name="sections[{{ $index }}][relatedItems][{{ $row }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Title">
                    <input name="sections[{{ $index }}][relatedItems][{{ $row }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description">
                    <input name="sections[{{ $index }}][relatedItems][{{ $row }}][detail]" value="{{ $item['detail'] ?? '' }}" placeholder="Detail">
                    <input name="sections[{{ $index }}][relatedItems][{{ $row }}][href]" value="{{ $item['href'] ?? '' }}" placeholder="/optional-link">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="relatedItems">
            <div class="page-item-grid page-item-grid--links">
                <input name="sections[{{ $index }}][relatedItems][__ITEM_INDEX__][id]" value="" placeholder="Internal ID">
                <input name="sections[{{ $index }}][relatedItems][__ITEM_INDEX__][title]" value="" placeholder="Title">
                <input name="sections[{{ $index }}][relatedItems][__ITEM_INDEX__][description]" value="" placeholder="Description">
                <input name="sections[{{ $index }}][relatedItems][__ITEM_INDEX__][detail]" value="" placeholder="Detail">
                <input name="sections[{{ $index }}][relatedItems][__ITEM_INDEX__][href]" value="" placeholder="/optional-link">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="relatedItems">+ Add related item</button>
    </div>

    {{-- Interface labels --}}
    <div class="page-editor-subpanel" data-section-fields="{{ $premiumTypes }}">
        <h3>Interface labels</h3>
        <p>Edit the short labels used inside diagrams, selectors, detail panels and comparison views.</p>
        <div class="portal-form-grid">
            @foreach ([
                'all' => 'All-items filter label',
                'center' => 'Centre label',
                'mobileCenter' => 'Mobile centre label',
                'detail' => 'Detail label',
                'outcomes' => 'Outcomes label',
                'stage' => 'Stage label',
                'outcome' => 'Outcome label',
                'selected' => 'Selected state label',
                'frameworks' => 'Frameworks column',
                'services' => 'Services column',
                'selectedFramework' => 'Selected framework label',
                'selectedService' => 'Selected service label',
                'characteristics' => 'Characteristics label',
                'risk' => 'Risk label',
                'next' => 'Next-step label',
                'support' => 'Related support label',
                'before' => 'Before label',
                'after' => 'After label',
                'change' => 'Change label',
                'deliverable' => 'Deliverable label',
                'milestoneOutcome' => 'Milestone outcome label',
                'milestone' => 'Milestone label',
            ] as $key => $label)
                <label>
                    <span>{{ $label }}</span>
                    <input name="sections[{{ $index }}][labels][{{ $key }}]" value="{{ data_get($section, 'labels.'.$key, '') }}">
                </label>
            @endforeach
        </div>
    </div>

    {{-- Buttons (hero, cta) --}}
    <div class="page-editor-subpanel" data-section-fields="hero,cta">
        <h3>Buttons</h3>
        <div data-repeater="buttons">
            @foreach ($cleanItems($section['buttons'] ?? []) as $row => $button)
                <div class="page-item-grid page-item-grid--button">
                    <input name="sections[{{ $index }}][buttons][{{ $row }}][label]" value="{{ $button['label'] ?? '' }}" placeholder="Button label">
                    <input name="sections[{{ $index }}][buttons][{{ $row }}][href]" value="{{ $button['href'] ?? '' }}" placeholder="/contact">
                    <select name="sections[{{ $index }}][buttons][{{ $row }}][style]">
                        @foreach ($buttonStyles as $value => $label)
                        <option value="{{ $value }}" @selected(($button['variant'] ?? $button['style'] ?? 'primary') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="buttons">
            <div class="page-item-grid page-item-grid--button">
                <input name="sections[{{ $index }}][buttons][__ITEM_INDEX__][label]" value="" placeholder="Button label">
                <input name="sections[{{ $index }}][buttons][__ITEM_INDEX__][href]" value="" placeholder="/contact">
                <select name="sections[{{ $index }}][buttons][__ITEM_INDEX__][style]">
                    @foreach ($buttonStyles as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="buttons">+ Add button</button>
    </div>

    {{-- Hero stats --}}
    <div class="page-editor-subpanel" data-section-fields="hero">
        <h3>Hero stats</h3>
        <div data-repeater="stats">
            @foreach ($cleanItems($section['stats'] ?? []) as $row => $stat)
                <div class="page-item-grid">
                    <input name="sections[{{ $index }}][stats][{{ $row }}][value]" value="{{ $stat['value'] ?? '' }}" placeholder="Value">
                    <input name="sections[{{ $index }}][stats][{{ $row }}][label]" value="{{ $stat['label'] ?? '' }}" placeholder="Label">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="stats">
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][stats][__ITEM_INDEX__][value]" value="" placeholder="Value">
                <input name="sections[{{ $index }}][stats][__ITEM_INDEX__][label]" value="" placeholder="Label">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="stats">+ Add stat</button>
    </div>

    {{-- Features --}}
    <div class="page-editor-subpanel" data-section-fields="featureGrid">
        <h3>Features</h3>
        <div data-repeater="features">
            @foreach ($cleanItems($section['features'] ?? []) as $row => $feature)
                <div class="page-item-grid">
                    <input name="sections[{{ $index }}][features][{{ $row }}][title]" value="{{ $feature['title'] ?? '' }}" placeholder="Feature title">
                    <input name="sections[{{ $index }}][features][{{ $row }}][description]" value="{{ $feature['description'] ?? '' }}" placeholder="Description">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="features">
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][features][__ITEM_INDEX__][title]" value="" placeholder="Feature title">
                <input name="sections[{{ $index }}][features][__ITEM_INDEX__][description]" value="" placeholder="Description">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="features">+ Add feature</button>
    </div>

    {{-- Cards --}}
    <div class="page-editor-subpanel" data-section-fields="cardGrid">
        <h3>Cards</h3>
        <div data-repeater="cards">
            @foreach ($cleanItems($section['cards'] ?? []) as $row => $card)
                <div class="page-item-grid page-item-grid--links">
                    <input name="sections[{{ $index }}][cards][{{ $row }}][title]" value="{{ $card['title'] ?? '' }}" placeholder="Card title">
                    <input name="sections[{{ $index }}][cards][{{ $row }}][description]" value="{{ $card['description'] ?? '' }}" placeholder="Description">
                    <input name="sections[{{ $index }}][cards][{{ $row }}][href]" value="{{ $card['href'] ?? '' }}" placeholder="/optional-link">
                    <input name="sections[{{ $index }}][cards][{{ $row }}][linkLabel]" value="{{ $card['linkLabel'] ?? '' }}" placeholder="Link label (optional)">
                    <input name="sections[{{ $index }}][cards][{{ $row }}][sentence]" value="{{ $card['sentence'] ?? '' }}" placeholder="Decision-guide sentence">
                    <input name="sections[{{ $index }}][cards][{{ $row }}][meta]" value="{{ $card['meta'] ?? '' }}" placeholder="Context label">
                    <textarea name="sections[{{ $index }}][cards][{{ $row }}][outputs]" rows="2" placeholder="Outputs, one per line">{{ $listValue($card['outputs'] ?? '') }}</textarea>
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="cards">
            <div class="page-item-grid page-item-grid--links">
                <input name="sections[{{ $index }}][cards][__ITEM_INDEX__][title]" value="" placeholder="Card title">
                <input name="sections[{{ $index }}][cards][__ITEM_INDEX__][description]" value="" placeholder="Description">
                <input name="sections[{{ $index }}][cards][__ITEM_INDEX__][href]" value="" placeholder="/optional-link">
                <input name="sections[{{ $index }}][cards][__ITEM_INDEX__][linkLabel]" value="" placeholder="Link label (optional)">
                <input name="sections[{{ $index }}][cards][__ITEM_INDEX__][sentence]" value="" placeholder="Decision-guide sentence">
                <input name="sections[{{ $index }}][cards][__ITEM_INDEX__][meta]" value="" placeholder="Context label">
                <textarea name="sections[{{ $index }}][cards][__ITEM_INDEX__][outputs]" rows="2" placeholder="Outputs, one per line"></textarea>
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="cards">+ Add card</button>
    </div>

    {{-- Metrics --}}
    <div class="page-editor-subpanel" data-section-fields="metricStrip">
        <h3>Metrics</h3>
        <div data-repeater="metrics">
            @foreach ($cleanItems($section['metrics'] ?? []) as $row => $metric)
                <div class="page-item-grid">
                    <input name="sections[{{ $index }}][metrics][{{ $row }}][value]" value="{{ $metric['value'] ?? '' }}" placeholder="Value">
                    <input name="sections[{{ $index }}][metrics][{{ $row }}][label]" value="{{ $metric['label'] ?? '' }}" placeholder="Label">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="metrics">
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][metrics][__ITEM_INDEX__][value]" value="" placeholder="Value">
                <input name="sections[{{ $index }}][metrics][__ITEM_INDEX__][label]" value="" placeholder="Label">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="metrics">+ Add metric</button>
    </div>

    {{-- Process steps --}}
    <div class="page-editor-subpanel" data-section-fields="processTimeline">
        <h3>Process steps</h3>
        <div data-repeater="steps">
            @foreach ($cleanItems($section['steps'] ?? []) as $row => $step)
                <div class="page-item-grid">
                    <input name="sections[{{ $index }}][steps][{{ $row }}][title]" value="{{ $step['title'] ?? '' }}" placeholder="Step title">
                    <input name="sections[{{ $index }}][steps][{{ $row }}][description]" value="{{ $step['description'] ?? '' }}" placeholder="Description">
                    <input name="sections[{{ $index }}][steps][{{ $row }}][outcome]" value="{{ $step['outcome'] ?? '' }}" placeholder="Outcome">
                    <input name="sections[{{ $index }}][steps][{{ $row }}][service]" value="{{ $step['service'] ?? '' }}" placeholder="Related service">
                    <input name="sections[{{ $index }}][steps][{{ $row }}][href]" value="{{ $step['href'] ?? '' }}" placeholder="/optional-link">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="steps">
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][steps][__ITEM_INDEX__][title]" value="" placeholder="Step title">
                <input name="sections[{{ $index }}][steps][__ITEM_INDEX__][description]" value="" placeholder="Description">
                <input name="sections[{{ $index }}][steps][__ITEM_INDEX__][outcome]" value="" placeholder="Outcome">
                <input name="sections[{{ $index }}][steps][__ITEM_INDEX__][service]" value="" placeholder="Related service">
                <input name="sections[{{ $index }}][steps][__ITEM_INDEX__][href]" value="" placeholder="/optional-link">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="steps">+ Add step</button>
    </div>

    {{-- Insights --}}
    <div class="page-editor-subpanel" data-section-fields="insightList">
        <h3>Insights</h3>
        <div data-repeater="insights">
            @foreach ($cleanItems($section['items'] ?? $section['insights'] ?? []) as $row => $item)
                <div class="page-item-grid page-item-grid--insights">
                    <input name="sections[{{ $index }}][insights][{{ $row }}][category]" value="{{ $item['category'] ?? '' }}" placeholder="Category">
                    <input name="sections[{{ $index }}][insights][{{ $row }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Title">
                    <input name="sections[{{ $index }}][insights][{{ $row }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description">
                    <input name="sections[{{ $index }}][insights][{{ $row }}][href]" value="{{ $item['href'] ?? '' }}" placeholder="/insights/example">
                    <input name="sections[{{ $index }}][insights][{{ $row }}][linkLabel]" value="{{ $item['linkLabel'] ?? '' }}" placeholder="Link label (optional)">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="insights">
            <div class="page-item-grid page-item-grid--insights">
                <input name="sections[{{ $index }}][insights][__ITEM_INDEX__][category]" value="" placeholder="Category">
                <input name="sections[{{ $index }}][insights][__ITEM_INDEX__][title]" value="" placeholder="Title">
                <input name="sections[{{ $index }}][insights][__ITEM_INDEX__][description]" value="" placeholder="Description">
                <input name="sections[{{ $index }}][insights][__ITEM_INDEX__][href]" value="" placeholder="/insights/example">
                <input name="sections[{{ $index }}][insights][__ITEM_INDEX__][linkLabel]" value="" placeholder="Link label (optional)">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="insights">+ Add insight</button>
    </div>

    {{-- Contact form labels --}}
    <div class="page-editor-subpanel" data-section-fields="contactForm">
        <h3>Form labels</h3>
        @php
            $contactLabelFields = [
                'eyebrow' => ['Contact eyebrow', 'Contact'],
                'name' => ['Name field', 'Name'],
                'email' => ['Email field', 'Email'],
                'phone' => ['Phone field', 'Phone'],
                'company' => ['Company field', 'Company'],
                'framework' => ['Framework field', 'Framework'],
                'frameworkPlaceholder' => ['Framework placeholder', 'Select framework'],
                'service' => ['Service field', 'Service'],
                'servicePlaceholder' => ['Service placeholder', 'Select service'],
                'companySize' => ['Company size field', 'Company size'],
                'companySizePlaceholder' => ['Company size placeholder', 'Select company size'],
                'complianceState' => ['Current state field', 'Current compliance state'],
                'complianceStatePlaceholder' => ['Current state placeholder', 'Select current state'],
                'needDriver' => ['Need driver field', "What's driving the need?"],
                'needDriverPlaceholder' => ['Need driver placeholder', 'Select driver'],
                'message' => ['Message field', 'Message'],
            ];
        @endphp
        <div class="portal-form-grid">
            @foreach ($contactLabelFields as $key => [$label, $default])
                <label><span>{{ $label }}</span><input name="sections[{{ $index }}][formLabels][{{ $key }}]" value="{{ data_get($section, 'formLabels.'.$key, $default) }}"></label>
            @endforeach
        </div>
    </div>

    {{-- Standards infographic / Difference grid items --}}
    <div class="page-editor-subpanel" data-section-fields="standardsInfographic,differenceWheel">
        <h3>Items</h3>
        <div data-repeater="items">
            @foreach ($cleanItems($section['items'] ?? []) as $row => $item)
                <div class="page-item-grid">
                    <input name="sections[{{ $index }}][items][{{ $row }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Item title">
                    <input name="sections[{{ $index }}][items][{{ $row }}][description]" value="{{ $item['description'] ?? '' }}" placeholder="Description">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="items">
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][items][__ITEM_INDEX__][title]" value="" placeholder="Item title">
                <input name="sections[{{ $index }}][items][__ITEM_INDEX__][description]" value="" placeholder="Description">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="items">+ Add item</button>
    </div>

    {{-- Testimonials --}}
    <div class="page-editor-subpanel" data-section-fields="testimonialSlider">
        <h3>Testimonials</h3>
        <div data-repeater="testimonials">
            @foreach ($cleanItems($section['testimonials'] ?? []) as $row => $testimonial)
                <div class="page-item-grid page-item-grid--testimonials">
                    <input name="sections[{{ $index }}][testimonials][{{ $row }}][quote]" value="{{ $testimonial['quote'] ?? '' }}" placeholder="Quote">
                    <input name="sections[{{ $index }}][testimonials][{{ $row }}][name]" value="{{ $testimonial['name'] ?? '' }}" placeholder="Name">
                    <input name="sections[{{ $index }}][testimonials][{{ $row }}][company]" value="{{ $testimonial['company'] ?? '' }}" placeholder="Company">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="testimonials">
            <div class="page-item-grid page-item-grid--testimonials">
                <input name="sections[{{ $index }}][testimonials][__ITEM_INDEX__][quote]" value="" placeholder="Quote">
                <input name="sections[{{ $index }}][testimonials][__ITEM_INDEX__][name]" value="" placeholder="Name">
                <input name="sections[{{ $index }}][testimonials][__ITEM_INDEX__][company]" value="" placeholder="Company">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="testimonials">+ Add testimonial</button>
    </div>

    {{-- FAQ items --}}
    <div class="page-editor-subpanel" data-section-fields="faq">
        <h3>FAQ items</h3>
        <div data-repeater="faqs">
            @foreach ($cleanItems($section['items'] ?? $section['faqs'] ?? []) as $row => $item)
                <div class="page-item-grid">
                    <input name="sections[{{ $index }}][faqs][{{ $row }}][question]" value="{{ $item['question'] ?? '' }}" placeholder="Question">
                    <input name="sections[{{ $index }}][faqs][{{ $row }}][answer]" value="{{ $item['answer'] ?? '' }}" placeholder="Answer">
                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                </div>
            @endforeach
        </div>
        <template data-item-template="faqs">
            <div class="page-item-grid">
                <input name="sections[{{ $index }}][faqs][__ITEM_INDEX__][question]" value="" placeholder="Question">
                <input name="sections[{{ $index }}][faqs][__ITEM_INDEX__][answer]" value="" placeholder="Answer">
                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
            </div>
        </template>
        <button type="button" class="repeater-add-btn" data-add-item="faqs">+ Add FAQ</button>
    </div>
    </div>
</details>
