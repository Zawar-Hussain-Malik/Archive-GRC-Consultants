<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Page;
use App\Notifications\NewPublicEnquiryNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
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

    public function standards(): View
    {
        return view('site.standards', ['selectedFramework' => 'iso-9001']);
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

        if ($adminEmail = config('mail.admin_notification_address')) {
            Notification::route('mail', $adminEmail)
                ->notify(new NewPublicEnquiryNotification($enquiry));
        }

        return back()->with('success', 'Thanks. Your enquiry has been received.');
    }

    private function renderSlug(string $slug): View
    {
        $page = Page::published()
            ->where('slug', Page::normalizeSlug($slug))
            ->firstOrFail();

        if ($page->slug === 'home') {
            return view('site.home-design', compact('page'));
        }

        if ($page->slug === 'services') {
            return view('site.services-design', compact('page'));
        }

        if (str_starts_with($page->slug, 'frameworks/')) {
            return view('site.standards', [
                'page' => $page,
                'selectedFramework' => str($page->slug)->afterLast('/')->toString(),
            ]);
        }

        return view('site.page', compact('page'));
    }
}
