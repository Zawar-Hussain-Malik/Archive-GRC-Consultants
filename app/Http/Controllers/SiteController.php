<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicEnquiryRequest;
use App\Models\Enquiry;
use App\Models\Page;
use App\Notifications\NewPublicEnquiryNotification;
use App\Services\EmailDeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Throwable;

class SiteController extends Controller
{
    public function __construct(private readonly EmailDeliveryService $deliveryService) {}

    public function home(): View
    {
        return $this->renderSlug('home');
    }

    public function show(string $slug): View
    {
        $normalized = Page::normalizeSlug($slug);

        abort_if($normalized === 'insights' || str_starts_with($normalized, 'case-studies'), 404);

        return $this->renderSlug($normalized);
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
            try {
                Notification::route('mail', $adminEmail)
                    ->notify(new NewPublicEnquiryNotification($enquiry));

                $this->deliveryService->delivered(
                    NewPublicEnquiryNotification::class,
                    $adminEmail,
                    'New website enquiry: '.$enquiry->focusLabel(),
                );
            } catch (Throwable $exception) {
                report($exception);
                $this->deliveryService->failed(
                    NewPublicEnquiryNotification::class,
                    $adminEmail,
                    'New website enquiry: '.$enquiry->focusLabel(),
                    $exception,
                );
            }
        }

        return back()->with('success', 'Thanks. Your enquiry has been received.');
    }

    private function renderSlug(string $slug): View
    {
        $page = Page::published()
            ->where('slug', Page::normalizeSlug($slug))
            ->firstOrFail();

        if ($page->template !== 'landing') {
            return view('site.page', compact('page'));
        }

        if ($page->slug === 'home') {
            return view('site.home-design', compact('page'));
        }

        if ($page->slug === 'services') {
            return view('site.services-design', compact('page'));
        }

        if ($page->slug === 'about-us') {
            return view('site.about-design', compact('page'));
        }

        if ($page->slug === 'contact-us') {
            return view('site.contact-design', compact('page'));
        }

        return view('site.page', compact('page'));
    }
}
