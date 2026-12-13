<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PortalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('portal.notifications', [
            'notifications' => $request->user('client')->portalNotifications()->paginate(20),
        ]);
    }

    public function read(Request $request, PortalNotification $notification): RedirectResponse
    {
        abort_unless($notification->client_user_id === $request->user('client')->id && $request->user('client')->portalNotifications()->whereKey($notification->id)->exists(), 404);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return $notification->url ? redirect($notification->url) : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user('client')->portalNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
