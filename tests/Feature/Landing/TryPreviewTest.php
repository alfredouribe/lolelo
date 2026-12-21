<?php

declare(strict_types=1);

use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Landing\TryPreviewResponseData;
use App\Jobs\SyncPlayerJob;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Riot\RateLimiter\RiotRateLimiter;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue as QueueFacade;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    // The landing follows the browser language (CR-007); these cases check the Spanish copy.
    $this->withHeader('Accept-Language', 'es');
    QueueFacade::fake();
    cache()->forever('ddragon:version', '16.22.1');
    RateLimiter::clear('try-preview:min:127.0.0.1');
    RateLimiter::clear('try-preview:day:127.0.0.1');
    $this->riot = fakeRiot()->seedPlayer('Kaiser', 'LAN', Platform::LA1, puuid: 'p1');
    $this->riot->league('p1', Platform::LA1, [
        $this->riot->entry(Queue::RankedSolo, 'PLATINUM', 'II', 57, 120, 98),
        $this->riot->entry(Queue::RankedFlex, 'GOLD', 'I', 10, 5, 5),
    ]);
});

/** @param  array<string, string>  $over */
function tryPreview(array $over = []): array
{
    return ['gameName' => 'Kaiser', 'tagLine' => 'LAN', 'platform' => 'LA1', 'queue' => 'RANKED_SOLO_5x5', 'templateSlug' => 'card', ...$over];
}

it('answers the real stats with the template defaults (AC-006-03/04)', function (): void {
    $this->postJson('/try/preview', tryPreview())
        ->assertOk()
        ->assertJsonMatchesDto(TryPreviewResponseData::class)
        ->assertJsonPath('templateSlug', 'card')
        ->assertJsonPath('config.fontFamily', 'montserrat')
        ->assertJsonPath('variables.riot_id', 'Kaiser#LAN')
        ->assertJsonPath('variables.rank_label', 'Platino II')
        ->assertJsonPath('variables.lp', 57)
        ->assertJsonPath('variables.level', 342)
        ->assertJsonPath('variables.streak', 0)
        ->assertJsonMissingPath('puuid');

    expect($this->riot->callCount('matchIdsByPuuid'))->toBe(0);
});

it('normalizes the tag like the contract says', function (): void {
    $this->postJson('/try/preview', tryPreview(['tagLine' => ' #LAN ', 'queue' => 'RANKED_FLEX_SR']))
        ->assertOk()
        ->assertJsonPath('variables.rank_label', 'Oro I');
});

it('persists nothing and syncs nothing (BR-006-2)', function (): void {
    $this->postJson('/try/preview', tryPreview())->assertOk();

    $this->assertDatabaseCount('players', 0);
    $this->assertDatabaseCount('rank_snapshots', 0);
    QueueFacade::assertNothingPushed();
    QueueFacade::assertNotPushed(SyncPlayerJob::class);
});

it('caches the account and the stats (Riot called once for 2 requests)', function (): void {
    $this->postJson('/try/preview', tryPreview())->assertOk();
    $this->postJson('/try/preview', tryPreview(['templateSlug' => 'vertical']))->assertOk()
        ->assertJsonPath('templateSlug', 'vertical');

    expect($this->riot->callCount('accountByRiotId'))->toBe(1)
        ->and($this->riot->callCount('summonerByPuuid'))->toBe(1)
        ->and($this->riot->callCount('leagueEntriesByPuuid'))->toBe(1);
});

it('answers 404 with the Riot ID and platform (AC-006-05)', function (array $over): void {
    $this->postJson('/try/preview', tryPreview($over))
        ->assertNotFound()
        ->assertJson(['code' => 'RIOT_ACCOUNT_NOT_FOUND'])
        ->assertJsonPath('message', fn (string $m) => str_contains($m, 'No encontramos') && str_contains($m, '(')); // "… en Latinoamérica Norte (LA1)"
})->with([
    'unknown Riot ID' => [['gameName' => 'Nadie']],
    'no summoner on the platform' => [['platform' => 'EUW1']],
]);

it('answers 422 per field', function (): void {
    $this->postJson('/try/preview', tryPreview(['gameName' => 'ab', 'tagLine' => 'x', 'templateSlug' => 'nope']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['gameName', 'tagLine', 'templateSlug']);
});

it('answers 503 when Riot fails', function (Throwable $e, string $code): void {
    $this->riot->failNext($e, 'accountByRiotId');

    $this->postJson('/try/preview', tryPreview())
        ->assertStatus(503)
        ->assertJson(['code' => $code]);
})->with([
    'down' => [new RiotUnavailable('down'), 'RIOT_UNAVAILABLE'],
    'rate limited' => [new RiotRateLimited(7), 'RIOT_RATE_LIMITED'],
]);

it('keeps a reserve of the Riot quota for widgets (BR-006-3)', function (): void {
    config(['riot.default_app_limits' => '10:10']);
    $limiter = app(RiotRateLimiter::class);
    for ($i = 0; $i < 8; $i++) {
        $limiter->reserve('americas', 'account-v1.by-riot-id');
    }

    expect($limiter->hasHeadroom('americas', 0.2))->toBeFalse()
        ->and($limiter->hasHeadroom('la1', 0.2))->toBeTrue();

    $this->postJson('/try/preview', tryPreview())
        ->assertStatus(503)
        ->assertJson(['code' => 'RIOT_RATE_LIMITED']);
    expect($this->riot->callCount('accountByRiotId'))->toBe(0);
});

it('limits 5 tries per minute per IP (AC-006-06)', function (): void {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/try/preview', tryPreview())->assertOk();
    }

    $this->postJson('/try/preview', tryPreview())
        ->assertStatus(429)
        ->assertJson(['code' => 'RATE_LIMITED'])
        ->assertJsonPath('message', fn (string $m) => str_contains($m, 'Hiciste muchas pruebas'));
});

it('limits 30 tries per day per IP (AC-006-06)', function (): void {
    for ($minute = 0; $minute < 6; $minute++) {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/try/preview', tryPreview())->assertOk();
        }
        $this->travel(61)->seconds();
    }

    $this->postJson('/try/preview', tryPreview())->assertStatus(429);
});
