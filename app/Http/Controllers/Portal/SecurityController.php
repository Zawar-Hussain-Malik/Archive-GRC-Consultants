<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeClientPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function edit(): View
    {
        return view('portal.security', ['clientUser' => auth('client')->user()]);
    }

    public function update(ChangeClientPasswordRequest $request): RedirectResponse
    {
        $clientUser = auth('client')->user();
        $clientUser->update([
            'password' => $request->validated('password'),
            'must_change_password' => false,
            'password_rotated_at' => now(),
        ]);

        $clientUser->accessEvents()->create([
            'client_id' => $clientUser->client_id,
            'type' => 'password_changed',
            'subject' => 'Password changed by client',
            'description' => 'The client portal user replaced their password after signing in.',
            'actor_name' => $clientUser->name,
            'actor_email' => $clientUser->email,
        ]);

        return redirect()->route('portal.dashboard')->with('success', 'Your password has been updated.');
    }
}
