<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('client')->check()) {
            return redirect(Auth::guard('client')->user()->role === 'auditor' ? '/portal/shared-packs' : '/portal/dashboard');
        }

        return view('portal.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'is_active' => true,
        ];

        if (! Auth::guard('client')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $clientUser = Auth::guard('client')->user();
        $clientUser->update(['last_login_at' => now()]);
        $clientUser->accessEvents()->create([
            'client_id' => $clientUser->client_id,
            'type' => 'signed_in',
            'subject' => 'Client portal sign-in',
            'description' => 'The client user signed in successfully.',
            'actor_name' => $clientUser->name,
            'actor_email' => $clientUser->email,
        ]);

        return $clientUser->role === 'auditor' ? redirect('/portal/shared-packs') : redirect()->intended('/portal/dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }
}
