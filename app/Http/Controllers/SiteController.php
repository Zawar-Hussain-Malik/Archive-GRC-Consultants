<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return $this->renderSlug('home');
    }

    public function show(string $slug): View
    {
        return $this->renderSlug($slug);
    }

    public function storeEnquiry(StorePublicEnquiryRequest $request): RedirectResponse
    {
        $enquiry = Enquiry::create([
            ...$request->validated(),
            'source' => 'Website',
            'status' => 'new',
            'priority' => 'medium',
            'tags' => [],
        ]);

        $enquiry->activities()->create([
            'type' => 'created',
            'body' => 'Request received from the website contact form.',
            'author' => 'System',
        ]);

        return back()->with('success', 'Thanks. Your enquiry has been received.');
    }

    private function renderSlug(string $slug): View
    {
        $page = Page::published()
            ->where('slug', Page::normalizeSlug($slug))
            ->firstOrFail();

        return view('site.page', compact('page'));
    }
}
