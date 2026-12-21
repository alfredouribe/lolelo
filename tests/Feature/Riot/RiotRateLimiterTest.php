<?php

declare(strict_types=1);

use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\RateLimiter\RiotRateLimiter;
use Illuminate\Support\Carbon;

beforeEach(fn () => Carbon::setTestNow('2026-12-20 12:00:00'));
afterEach(fn () => Carbon::setTestNow());

it('parses Riot limit headers', function (): void {
    expect(RiotRateLimiter::parse('20:1,100:120'))->toBe([[20, 1], [100, 120]])
        ->and(RiotRateLimiter::parse(''))->toBe([])
        ->and(RiotRateLimiter::parse('garbage, 5:0, 3:10'))->toBe([[3, 10]]);
});

it('enforces the default app limit per host (AC-003-09)', function (): void {
    config(['riot.default_app_limits' => '3:10']);
    $limiter = app(RiotRateLimiter::class);

    foreach (range(1, 3) as $_) {
        $limiter->reserve('la1', 'summoner-v4.by-puuid');
    }

    expect(fn () => $limiter->reserve('la1', 'league-v4.entries-by-puuid'))
        ->toThrow(fn (RiotRateLimited $e) => expect($e->retryAfter)->toBeGreaterThan(0)->toBeLessThanOrEqual(10));

    // Other hosts have their own budget.
    $limiter->reserve('americas', 'account-v1.by-puuid');
});

it('frees the budget when the window passes', function (): void {
    config(['riot.default_app_limits' => '1:10']);
    $limiter = app(RiotRateLimiter::class);

    $limiter->reserve('la1', 'm');
    Carbon::setTestNow(now()->addSeconds(10));

    $limiter->reserve('la1', 'm');
})->throwsNoExceptions();

it('learns method limits from the headers', function (): void {
    config(['riot.default_app_limits' => '100:1']);
    $limiter = app(RiotRateLimiter::class);
    $limiter->recordLimits('la1', 'league', null, '2:10');

    $limiter->reserve('la1', 'league');
    $limiter->reserve('la1', 'league');

    expect(fn () => $limiter->reserve('la1', 'league'))->toThrow(RiotRateLimited::class);
    $limiter->reserve('la1', 'summoner');
});

it('blocks after a Riot 429 for Retry-After seconds', function (?string $type, bool $otherMethodBlocked): void {
    $limiter = app(RiotRateLimiter::class);
    $limiter->block('la1', 'league', 30, $type);

    expect(fn () => $limiter->reserve('la1', 'league'))
        ->toThrow(fn (RiotRateLimited $e) => expect($e->retryAfter)->toBe(30));

    $other = fn () => $limiter->reserve('la1', 'summoner');
    $otherMethodBlocked ? expect($other)->toThrow(RiotRateLimited::class) : $other();

    Carbon::setTestNow(now()->addSeconds(31));
    $limiter->reserve('la1', 'league');
})->with([
    'application' => ['application', true],
    'missing type' => [null, true],
    'method' => ['method', false],
]);

it('does not block on service 429s (Riot side)', function (): void {
    $limiter = app(RiotRateLimiter::class);
    $limiter->block('la1', 'league', 30, 'service');

    $limiter->reserve('la1', 'league');
})->throwsNoExceptions();
