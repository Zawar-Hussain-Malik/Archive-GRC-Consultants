<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    private const SECTION_TYPES = [
        'hero' => 'Hero',
        'richText' => 'Rich text',
        'featureGrid' => 'Feature grid',
        'cardGrid' => 'Card grid',
        'metricStrip' => 'Metric strip',
        'processTimeline' => 'Process timeline',
        'insightList' => 'Insight list',
        'standardsInfographic' => 'Standards infographic',
        'differenceWheel' => 'Difference grid',
        'testimonialSlider' => 'Testimonials',
        'faq' => 'FAQ',
        'cta' => 'Call to action',
        'contactForm' => 'Contact form',
    ];

    private const BACKGROUNDS = [
        'white' => 'White',
        'light' => 'Light',
        'dark' => 'Dark',
        'primary' => 'Primary',
    ];

    private const BUTTON_STYLES = [
        'primary' => 'Primary',
        'secondary' => 'Secondary',
        'ghost' => 'Ghost',
    ];

    public function index(): View
    {
        return view('admin.pages.index', [
            'pages' => Page::latest('updated_at')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->pageForm('admin.pages.create', new Page([
            'template' => 'standard',
            'status' => 'draft',
            'seo' => [],
            'sections' => $this->starterSections(),
        ]));
    }

    public function store(UpdatePageRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $page = Page::create([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'template' => $validated['template'],
            'status' => $validated['status'],
            'seo' => $this->seoFrom($validated),
            'sections' => $this->sectionsFrom($validated['sections'] ?? []),
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page created.');
    }

    public function edit(Page $page): View
    {
        return $this->pageForm('admin.pages.edit', $page);
    }

    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $validated = $request->validated();

        $page->update([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'template' => $validated['template'],
            'status' => $validated['status'],
            'seo' => $this->seoFrom($validated),
            'sections' => $this->sectionsFrom($validated['sections'] ?? []),
            'published_at' => $validated['status'] === 'published' ? ($page->published_at ?: now()) : null,
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page updated.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    private function pageForm(string $view, Page $page): View
    {
        return view($view, [
            'page' => $page,
            'sections' => $this->editableSections($page->sections ?? []),
            'sectionTypes' => self::SECTION_TYPES,
            'backgrounds' => self::BACKGROUNDS,
            'buttonStyles' => self::BUTTON_STYLES,
        ]);
    }

    private function seoFrom(array $validated): array
    {
        return [
            'metaTitle' => $this->cleanValue($validated['seo_meta_title'] ?? null) ?: $validated['title'],
            'metaDescription' => $this->cleanValue($validated['seo_meta_description'] ?? null) ?: '',
        ];
    }

    private function editableSections(array $sections): array
    {
        $sections = array_values($sections);

        return [
            ...$sections,
            ...$this->blankSections(2),
        ];
    }

    private function starterSections(): array
    {
        return [
            [
                'id' => 'hero',
                'type' => 'hero',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'title' => '',
                'subtitle' => '',
                'body' => '',
                'buttons' => [],
            ],
            [
                'id' => 'content',
                'type' => 'richText',
                'isVisible' => true,
                'background' => ['color' => 'white'],
                'title' => '',
                'html' => '',
            ],
        ];
    }

    private function blankSections(int $count): array
    {
        return array_fill(0, $count, [
            'id' => '',
            'type' => 'richText',
            'isVisible' => false,
            'background' => ['color' => 'white'],
            'title' => '',
        ]);
    }

    private function sectionsFrom(array $submittedSections): array
    {
        return collect($submittedSections)
            ->sortBy(fn (array $section, int $index): int => (int) ($section['sort_order'] ?? $index))
            ->values()
            ->reject(fn (array $section): bool => $this->isDeleted($section) || $this->isBlankSection($section))
            ->map(fn (array $section, int $index): array => $this->sectionFrom($section, $index))
            ->values()
            ->all();
    }

    private function sectionFrom(array $section, int $index): array
    {
        $type = array_key_exists($section['type'] ?? '', self::SECTION_TYPES) ? $section['type'] : 'richText';
        $title = $this->cleanValue($section['title'] ?? null);
        $id = $this->cleanValue($section['id'] ?? null) ?: Str::slug(($title ?: $type).'-'.($index + 1));
        $background = $this->cleanValue($section['background_color'] ?? null);

        $normalised = [
            'id' => $id,
            'type' => $type,
            'isVisible' => (bool) ($section['isVisible'] ?? false),
            'background' => [
                'color' => array_key_exists($background, self::BACKGROUNDS) ? $background : 'white',
            ],
        ];

        foreach (['eyebrow', 'title', 'subtitle', 'intro', 'body', 'html', 'image', 'imageAlt', 'submitLabel'] as $key) {
            if (($value = $this->cleanValue($section[$key] ?? null)) !== null) {
                $normalised[$key] = $value;
            }
        }

        if ($type === 'featureGrid') {
            $columns = (int) ($section['columns'] ?? 3);
            $normalised['columns'] = in_array($columns, [2, 3, 4], true) ? $columns : 3;
            $normalised['features'] = $this->titleDescriptionRows($section['features'] ?? []);
        }

        if ($type === 'cardGrid') {
            $normalised['variant'] = $this->cleanValue($section['variant'] ?? null) ?: 'boxed';
            $normalised['cards'] = $this->cardRows($section['cards'] ?? []);
        }

        if ($type === 'metricStrip') {
            $normalised['metrics'] = $this->valueLabelRows($section['metrics'] ?? []);
        }

        if ($type === 'processTimeline') {
            $normalised['steps'] = $this->titleDescriptionRows($section['steps'] ?? []);
        }

        if ($type === 'insightList') {
            $normalised['items'] = $this->insightRows($section['insights'] ?? []);
        }

        if (in_array($type, ['standardsInfographic', 'differenceWheel'], true)) {
            $normalised['items'] = $this->titleDescriptionRows($section['items'] ?? []);
        }

        if ($type === 'testimonialSlider') {
            $normalised['testimonials'] = $this->testimonialRows($section['testimonials'] ?? []);
        }

        if ($type === 'faq') {
            $normalised['items'] = $this->faqRows($section['faqs'] ?? []);
        }

        if (in_array($type, ['hero', 'cta'], true)) {
            $normalised['buttons'] = $this->buttonRows($section['buttons'] ?? []);
        }

        if ($type === 'hero') {
            $normalised['stats'] = $this->valueLabelRows($section['stats'] ?? []);
        }

        return $normalised;
    }

    private function isDeleted(array $section): bool
    {
        return (bool) ($section['_delete'] ?? false);
    }

    private function isBlankSection(array $section): bool
    {
        $copyKeys = ['id', 'eyebrow', 'title', 'subtitle', 'intro', 'body', 'html', 'image', 'imageAlt', 'submitLabel'];

        foreach ($copyKeys as $key) {
            if ($this->cleanValue($section[$key] ?? null) !== null) {
                return false;
            }
        }

        foreach (['buttons', 'stats', 'features', 'cards', 'metrics', 'steps', 'insights', 'items', 'testimonials', 'faqs'] as $key) {
            if (! empty($this->nonEmptyRows($section[$key] ?? []))) {
                return false;
            }
        }

        return true;
    }

    private function titleDescriptionRows(array $rows): array
    {
        return $this->nonEmptyRows($rows, ['title', 'description']);
    }

    private function valueLabelRows(array $rows): array
    {
        return $this->nonEmptyRows($rows, ['value', 'label']);
    }

    private function cardRows(array $rows): array
    {
        return $this->nonEmptyRows($rows, ['title', 'description', 'href']);
    }

    private function insightRows(array $rows): array
    {
        return $this->nonEmptyRows($rows, ['category', 'title', 'description', 'href']);
    }

    private function testimonialRows(array $rows): array
    {
        return $this->nonEmptyRows($rows, ['quote', 'name', 'company']);
    }

    private function faqRows(array $rows): array
    {
        return $this->nonEmptyRows($rows, ['question', 'answer']);
    }

    private function buttonRows(array $rows): array
    {
        return collect($rows)
            ->map(function (array $row): array {
                $label = $this->cleanValue($row['label'] ?? null);
                $href = $this->cleanValue($row['href'] ?? null);
                $style = $this->cleanValue($row['style'] ?? null) ?: 'primary';

                if ($label === null && $href === null) {
                    return [];
                }

                return [
                    'label' => $label ?: 'Learn more',
                    'href' => $href ?: '#',
                    'variant' => array_key_exists($style, self::BUTTON_STYLES) ? $style : 'primary',
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function nonEmptyRows(array $rows, array $keys = []): array
    {
        return collect($rows)
            ->map(function (array $row) use ($keys): array {
                $keys = $keys ?: array_keys($row);

                return collect($keys)
                    ->mapWithKeys(fn (string $key): array => [$key => $this->cleanValue($row[$key] ?? null)])
                    ->filter(fn (?string $value): bool => $value !== null)
                    ->all();
            })
            ->filter()
            ->values()
            ->all();
    }

    private function cleanValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
