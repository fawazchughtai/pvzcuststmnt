<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// add this:
use App\Http\Middleware\EnsureAddonAuthenticated;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 1) Register route middleware alias (Laravel 12 replacement for Kernel.php $routeMiddleware)
        $middleware->alias([
            'addon.auth' => EnsureAddonAuthenticated::class,
        ]);

        // 2) CSRF exception for Scriptcase POST (no querystrings)
        // Dev login will still work; later Scriptcase will POST to this endpoint.
        $middleware->validateCsrfTokens(except: [
            'auth/validate',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
