<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /** specs/contract.md "Rate limits". */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('oauth', fn (Request $request) => Limit::perMinute(20)->by('oauth:'.$request->ip()));
    }
}
