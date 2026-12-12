<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateClientPortalProfileRequest;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('portal.profile', [
            'clientUser' => $request->user('client')->load('client'),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(UpdateClientPortalProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $request->user('client')->update([
            'name' => $validated['name'],
            'title' => $validated['title'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'timezone' => $validated['timezone'],
            'notification_preferences' => [
                'portal_updates' => (bool) ($validated['portal_updates'] ?? false),
                'email_updates' => (bool) ($validated['email_updates'] ?? false),
            ],
        ]);

        return back()->with('success', 'Your profile preferences have been updated.');
    }
}
