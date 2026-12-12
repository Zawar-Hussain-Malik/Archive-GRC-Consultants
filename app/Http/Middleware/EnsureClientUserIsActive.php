<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientUser = $request->user('client');

        if ($clientUser && (! $clientUser->is_active || ! $clientUser->client || $clientUser->client->trashed())) {
            Auth::guard('client')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('portal.login')->withErrors([
                'email' => 'This client portal account is inactive. Please contact Achieve GRC Consultants.',
            ]);
        }

        return $next($request);
    }
}
