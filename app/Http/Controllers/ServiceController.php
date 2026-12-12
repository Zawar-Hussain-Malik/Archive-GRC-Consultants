<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Service;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $page = Page::published()->where('slug', 'services')->firstOrFail();
        $services = Service::published()
            ->with(['frameworks' => fn ($query) => $query->published()->orderBy('frameworks.order')])
            ->orderBy('order')
            ->get();

        return view('site.services-design', compact('page', 'services'));
    }

    public function show(string $slug): View
    {
        $service = Service::published()
            ->where('slug', $slug)
            ->with(['frameworks' => fn ($query) => $query->published()->orderBy('frameworks.order')])
            ->firstOrFail();

        $page = Page::published()->where('slug', 'services/'.$slug)->first();
        if (! $page) {
            return view('site.service-show', compact('service'));
        }

        $page->title = $service->title;
        $page->seo = [
            ...($page->seo ?? []),
            'metaTitle' => $service->title,
            'metaDescription' => $service->description ?? '',
        ];
        $page->sections = collect($page->sections ?? [])
            ->map(function (array $section) use ($service): array {
                if (($section['type'] ?? '') === 'hero') {
                    $section['title'] = $service->title;
                    $section['subtitle'] = $service->description;
                }

                return $section;
            })
            ->all();

        return view('site.page', compact('page', 'service'));
    }
}
