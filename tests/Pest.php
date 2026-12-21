<?php

declare(strict_types=1);

use App\Riot\Contracts\RiotClient;
use App\Riot\FakeRiotClient;
use App\Support\Stubs;
use Illuminate\Support\Facades\Route;
use Tests\Support\ContractAssertions;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case
|--------------------------------------------------------------------------
*/

pest()->extend(TestCase::class)->in('Feature', 'Contract');

ContractAssertions::register();

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Register routes/stubs.php for the current test (APP_STUBS=true).
 * Routes are registered at boot, so flipping the config alone is not enough.
 */
function enableStubs(): void
{
    config(['app.stubs' => true]);

    Route::group([], base_path('routes/stubs.php'));

    $routes = app('router')->getRoutes();
    $routes->refreshNameLookups();
    $routes->refreshActionLookups();
}

/** Log in the stub fixture user (same as GET /auth/google/redirect in stub mode). */
function stubLogin(): void
{
    test()->withSession([Stubs::SESSION_KEY => true]);
}

/** The in-memory Riot API bound for this test (tests/TestCase.php). */
function fakeRiot(): FakeRiotClient
{
    $riot = app(RiotClient::class);
    assert($riot instanceof FakeRiotClient);

    return $riot;
}
