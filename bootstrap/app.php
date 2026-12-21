<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Support\Stubs;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Registered last so stub routes take precedence over any real route with the same URI.
            if (Stubs::enabled()) {
                Route::group([], base_path('routes/stubs.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class, // before HandleInertiaRequests: shared `locale` and flashes use it
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // `auth` has higher priority than appended web middleware; the guest flash needs the locale.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: SetLocale::class);

        // AC-001-07: guests go to `home` (intended URL is kept by redirect()->guest()).
        $middleware->redirectGuestsTo(function (Request $request): string {
            if (! $request->expectsJson()) {
                $request->session()->flash('error', __('auth.login_required'));
            }

            return route('home');
        });

        // Authenticated user hitting a `guest` route (e.g. auth.google.redirect) → dashboard.
        $middleware->redirectUsersTo(fn (): string => Route::has('dashboard') ? route('dashboard') : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
