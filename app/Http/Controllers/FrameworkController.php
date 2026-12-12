<?php

namespace App\Http\Controllers;

use App\Models\Framework;
use App\Models\Page;
use Illuminate\View\View;

class FrameworkController extends Controller
{
    public function index(): View
    {
        $page = Page::published()->where('slug', 'frameworks')->firstOrFail();

        $frameworks = Framework::published()
            ->with(['services' => fn ($query) => $query->published()->orderBy('services.order')])
            ->orderBy('order')
            ->get()
            ->map(fn (Framework $framework): array => $framework->presentation());

        return view('site.standards', [
            'page' => $page,
            'selectedFramework' => $frameworks->first()['slug'] ?? 'iso-9001',
            'frameworks' => $frameworks->all(),
        ]);
    }

    public function show(string $slug): View
    {
        $framework = Framework::where('slug', $slug)
            ->where('is_published', true)
            ->with(['services' => fn ($query) => $query->published()->orderBy('services.order')])
            ->firstOrFail();

        $page = Page::published()->where('slug', 'frameworks/'.$slug)->first();
        if ($page) {
            $page->title = $framework->title;
            $page->seo = [
                ...($page->seo ?? []),
                'metaTitle' => $framework->title,
                'metaDescription' => $framework->description ?? '',
            ];
            $page->sections = collect($page->sections ?? [])
                ->map(function (array $section) use ($framework): array {
                    if (($section['type'] ?? '') === 'hero') {
                        $section['title'] = $framework->title;
                        $section['subtitle'] = $framework->description;
                    }

                    return $section;
                })
                ->all();

            return view('site.page', compact('page', 'framework'));
        }

        return view('site.framework-show', compact('framework'));
    }
}
