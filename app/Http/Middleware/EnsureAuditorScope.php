<?php

namespace App\Http\Middleware;

use App\Models\ClientUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuditorScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = ClientUser::findOrFail($request->user('client')->id);
        Auth::guard('client')->setUser($user);
        if (! $user->is_active || ! $user->client || $user->client->trashed()) {
            return app(EnsureClientUserIsActive::class)->handle($request, $next);
        }
        if ($user->role === 'auditor') {
            if ($user->must_change_password && ! $request->routeIs('portal.security.*')) {
                return redirect()->route('portal.security.edit');
            }
            if ($request->routeIs('portal.dashboard')) {
                return redirect()->route('portal.shared-packs.index');
            }
            abort_unless($request->routeIs('portal.shared-packs.*', 'portal.security.*'), 404);
            if ($request->routeIs('portal.shared-packs.*')) {
                abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);
            }
        }
        $response = $next($request);
        if ($request->routeIs('portal.packs.*', 'portal.shared-packs.*') || ($user->role === 'auditor' && $request->routeIs('portal.security.*'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
