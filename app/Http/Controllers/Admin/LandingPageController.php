<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLandingPageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function edit(): View
    {
        $page = Page::where('slug', 'home')->firstOrFail();
        $sections = collect($page->sections ?? []);

        return view('admin.landing.edit', [
            'page' => $page,
            'hero' => $sections->firstWhere('type', 'hero') ?? [],
            'security' => $sections->firstWhere('id', 'home-security-ecosystem') ?? [],
            'trust' => $sections->firstWhere('id', 'home-trust-strip') ?? [],
            'metrics' => $sections->firstWhere('type', 'metricStrip') ?? [],
            'services' => $sections->firstWhere('type', 'cardGrid') ?? [],
            'why' => $sections->firstWhere('id', 'home-why-showcase') ?? [],
            'standards' => $sections->firstWhere('id', 'home-framework-constellation') ?? [],
            'process' => $sections->firstWhere('type', 'processTimeline') ?? [],
            'results' => $sections->firstWhere('id', 'home-results-story') ?? [],
            'contact' => $sections->firstWhere('type', 'contactForm') ?? [],
        ]);
    }

    public function update(UpdateLandingPageRequest $request): RedirectResponse
    {
        $page = Page::where('slug', 'home')->firstOrFail();
        $validated = $request->validated();
        $sections = $page->sections ?? [];

        $this->mergeSection($sections, ['type' => 'hero'], [
            'eyebrow' => $validated['hero']['eyebrow'] ?? null,
            'title' => $validated['hero']['title'],
            'subtitle' => $validated['hero']['subtitle'],
            'buttons' => $this->buttons($validated['hero']),
        ], ['id' => 'home-hero', 'type' => 'hero']);

        $this->mergeSection($sections, ['id' => 'home-trust-strip'], [
            'items' => collect(preg_split('/\r\n|\r|\n/', $validated['trust']['items'] ?? ''))
                ->map(fn (string $item): string => trim($item))
                ->filter()
                ->map(fn (string $item): array => ['title' => $item])
                ->values()
                ->all(),
        ], ['type' => 'trustStrip']);

        $this->mergeSection($sections, ['type' => 'cardGrid'], $validated['services'], ['id' => 'home-offers', 'type' => 'cardGrid']);
        $this->mergeSection($sections, ['id' => 'home-why-showcase'], $validated['why'], ['type' => 'featureShowcase']);
        $this->mergeSection($sections, ['id' => 'home-framework-constellation'], $validated['standards'], ['type' => 'frameworkConstellation']);
        $existingProcess = collect($sections)->firstWhere('type', 'processTimeline') ?? [];
        $existingProcessDescriptions = collect($existingProcess['steps'] ?? $existingProcess['items'] ?? [])->pluck('description')->values();
        $processSteps = collect(['Plan', 'Do', 'Check', 'Act'])
            ->map(fn (string $title, int $index): array => [
                'title' => $title,
                'description' => trim((string) data_get(
                    $validated,
                    "process.steps.{$index}.description",
                    $existingProcessDescriptions->get($index, ''),
                )),
            ])->all();
        $this->mergeSection($sections, ['type' => 'processTimeline'], [
            'eyebrow' => data_get($validated, 'process.eyebrow'),
            'title' => data_get($validated, 'process.title'),
            'intro' => data_get($validated, 'process.intro'),
            'steps' => $processSteps,
        ], ['id' => 'home-process', 'type' => 'processTimeline']);

        $contact = $validated['contact'];
        $existingContact = collect($sections)->firstWhere('type', 'contactForm') ?? [];
        $this->mergeSection($sections, ['type' => 'contactForm'], [
            'title' => $contact['title'],
            'body' => $contact['body'] ?? null,
            'submitLabel' => $contact['submitLabel'],
            'formLabels' => [
                ...($existingContact['formLabels'] ?? []),
            ],
        ], ['id' => 'contact', 'type' => 'contactForm']);

        $page->update([
            'seo' => [
                ...($page->seo ?? []),
                'metaTitle' => $validated['seo_meta_title'],
                'metaDescription' => $validated['seo_meta_description'] ?? '',
            ],
            'sections' => $sections,
        ]);

        return redirect()->route('admin.landing.edit')->with('success', 'Landing page content updated. The layout and catalogue remain protected.');
    }

    private function buttons(array $hero): array
    {
        return collect([
            ['label' => $hero['primary_label'], 'href' => $hero['primary_href'], 'variant' => 'primary'],
            ['label' => $hero['secondary_label'] ?? null, 'href' => $hero['secondary_href'] ?? null, 'variant' => 'ghost'],
        ])->filter(fn (array $button): bool => filled($button['label']) && filled($button['href']))->values()->all();
    }

    private function mergeSection(array &$sections, array $selector, array $changes, array $defaults): void
    {
        foreach ($sections as $index => $section) {
            $matches = collect($selector)->every(fn ($value, string $key): bool => ($section[$key] ?? null) === $value);
            if ($matches) {
                $sections[$index] = [...$section, ...$changes];

                return;
            }
        }

        $sections[] = [
            'isVisible' => true,
            'background' => ['color' => 'white'],
            ...$defaults,
            ...$changes,
        ];
    }
}
