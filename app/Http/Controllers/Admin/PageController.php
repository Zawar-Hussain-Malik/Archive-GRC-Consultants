<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.index', [
            'pages' => Page::latest('updated_at')->get(),
        ]);
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', [
            'page' => $page,
            'seoJson' => json_encode($page->seo ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'sectionsJson' => json_encode($page->sections ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $validated = $request->validated();

        $page->update([
            'title' => $validated['title'],
            'slug' => Page::normalizeSlug($validated['slug']),
            'template' => $validated['template'],
            'status' => $validated['status'],
            'seo' => json_decode($validated['seo_json'], true),
            'sections' => json_decode($validated['sections_json'], true),
            'published_at' => $validated['status'] === 'published' ? ($page->published_at ?: now()) : null,
        ]);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page updated.');
    }
}
