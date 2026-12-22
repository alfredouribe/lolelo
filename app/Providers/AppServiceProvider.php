<?php

declare(strict_types=1);

namespace App\Providers;

use App\Data\Enums\ErrorCode;
use App\Data\Shared\ErrorData;
use App\Inertia\PublicPagesSsrGateway;
use App\Riot\Contracts\RiotClient;
use App\Riot\HttpRiotClient;
use App\Riot\RateLimiter\RiotRateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Ssr\Gateway;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // CR-011: SSR for public pages only, with short timeouts.
        $this->app->singleton(Gateway::class, PublicPagesSsrGateway::class);

        // BR-003-4: tests bind FakeRiotClient instead (tests/TestCase.php).
        $this->app->singleton(RiotClient::class, fn ($app) => new HttpRiotClient(
            $app->make(RiotRateLimiter::class),
            (string) config('riot.api_key'),
            (int) config('riot.timeout'),
        ));
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /** specs/contract.md "Rate limits". */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute(20)->by('oauth:'.$request->ip()));

        RateLimiter::for('players-lookup', fn (Request $request) => Limit::perMinute(30)
            ->by('players-lookup:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
            ->response(fn (Request $request, array $headers) => response()->json(
                new ErrorData(
                    ErrorCode::RateLimited,
                    __('riot.errors.too_many_lookups', ['seconds' => (int) ($headers['Retry-After'] ?? 60)]),
                    (int) ($headers['Retry-After'] ?? 60),
                ),
                429,
                $headers,
            )));

        // AC-006-06: 5/min and 30/day per IP.
        $tooManyTries = fn (Request $request, array $headers) => response()->json(
            new ErrorData(
                ErrorCode::RateLimited,
                __('riot.errors.too_many_tries', ['seconds' => (int) ($headers['Retry-After'] ?? 60)]),
                (int) ($headers['Retry-After'] ?? 60),
            ),
            429,
            $headers,
        );
        RateLimiter::for('try-preview', fn (Request $request) => [
            Limit::perMinute(5)->by('try-preview:min:'.$request->ip())->response($tooManyTries),
            Limit::perDay(30)->by('try-preview:day:'.$request->ip())->response($tooManyTries),
        ]);

        // AC-005-15: per IP + token; the client treats 429 like a network error (backoff).
        // BR-007-4: editor preview, per user.
        RateLimiter::for('widgets-preview', fn (Request $request) => Limit::perMinute((int) config('custom_code.preview_per_minute'))
            ->by('widgets-preview:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('render', fn (Request $request) => Limit::perMinute((int) config('render.rate_per_minute'))
            ->by('render:'.$request->ip().':'.(string) $request->route('token'))
            ->response(fn (Request $request, array $headers) => response()->json(
                new ErrorData(ErrorCode::RateLimited, 'Too many requests.', (int) ($headers['Retry-After'] ?? 60)),
                429,
                $headers,
            )));
    }
}
