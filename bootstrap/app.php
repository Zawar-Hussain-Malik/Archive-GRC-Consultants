<?php

use App\Http\Middleware\AuditAdminMutation;
use App\Http\Middleware\RequireAdminRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);
        $middleware->alias([
            'admin.role' => RequireAdminRole::class,
            'audit.admin' => AuditAdminMutation::class,
        ]);
        $middleware->redirectGuestsTo(
            fn ($request) => $request->is('portal') || $request->is('portal/*')
                ? route('portal.login')
                : route('login')
        );
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
