<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        abort_unless($user && ($user->is_active ?? true) && ($user->isAdmin() || $user->isConsultant()), 403, 'Your staff account does not have active access.');

        return $next($request);
    }
}
