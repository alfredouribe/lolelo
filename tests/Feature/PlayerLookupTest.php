<?php

declare(strict_types=1);

use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Players\PlayerLookupData;
use App\Data\Shared\ErrorData;
use App\Jobs\SyncPlayerJob;
use App\Models\Player;
use App\Models\User;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue as QueueFacade;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    cache()->forever('ddragon:version', '16.22.1');
    $this->riot = fakeRiot()->seedPlayer('Kaiser', 'LAN', Platform::LA1, puuid: 'p1');
    $this->riot->league('p1', Platform::LA1, [$this->riot->entry(Queue::RankedSolo, 'PLATINUM', 'II', 57, 120, 98)]);
    $this->user = User::factory()->create();
});

function lookup(array $query = []): string
{
    return '/players/lookup?'.http_build_query([
        'gameName' => 'Kaiser', 'tagLine' => 'LAN', 'platform' => 'LA1', 'queue' => 'RANKED_SOLO_5x5', ...$query,
    ]);
}

it('resolves the player and answers pending on the first lookup (AC-003-11)', function (): void {
    QueueFacade::fake();

    $this->actingAs($this->user)->getJson(lookup())
        ->assertOk()
        ->assertJsonMatchesDto(PlayerLookupData::class)
        ->assertJsonPath('player.riotId', 'Kaiser#LAN')
        ->assertJsonPath('player.platform', 'LA1')
        ->assertJsonPath('player.region', 'americas')
        ->assertJsonPath('player.level', 342)
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('variables', null)
        ->assertJsonMissingPath('player.puuid');

    QueueFacade::assertPushed(SyncPlayerJob::class);
    expect(Player::sole()->last_looked_up_at)->not->toBeNull();
});

it('returns variables once synced, in the requested or the user locale', function (): void {
    // QUEUE_CONNECTION=sync in tests: the first lookup syncs immediately.
    $this->actingAs($this->user)->getJson(lookup());

    $this->actingAs($this->user)->getJson(lookup())
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('variables.rank_label', 'Platino II')
        ->assertJsonPath('variables.queue_label', 'Solo/Dúo')
        ->assertJsonMatchesDto(PlayerLookupData::class);

    $this->actingAs($this->user)->getJson(lookup(['locale' => 'en']))->assertJsonPath('variables.rank_label', 'Platinum II');
});

it('normalizes the Riot ID: spaces, leading # and casing', function (): void {
    QueueFacade::fake();

    $this->actingAs($this->user)->getJson(lookup(['gameName' => '  kaiser ', 'tagLine' => '#lan']))
        ->assertOk()
        ->assertJsonPath('player.riotId', 'Kaiser#LAN'); // canonical casing from Riot
});

it('shares one player row and caches the Riot ID resolution (AC-004-24)', function (): void {
    QueueFacade::fake();
    $other = User::factory()->create();

    $this->actingAs($this->user)->getJson(lookup())->assertOk();
    $this->actingAs($other)->getJson(lookup(['gameName' => 'KAISER']))->assertOk();

    expect(Player::count())->toBe(1)
        ->and($this->riot->callCount('accountByRiotId'))->toBe(1) // cache key is case-insensitive
        ->and($this->riot->callCount('summonerByPuuid'))->toBe(1);

    $this->actingAs($other)->getJson(lookup())->assertOk();
    expect($this->riot->callCount('accountByRiotId'))->toBe(1);
});

it('answers 404 for unknown Riot IDs and for accounts without a summoner there (AC-004-21)', function (): void {
    $this->riot->seedAccountOnly('Viajero', 'EUW', 'p9');

    $this->actingAs($this->user)->getJson(lookup(['gameName' => 'Nadie', 'tagLine' => 'X1']))
        ->assertNotFound()
        ->assertJsonPath('code', 'RIOT_ACCOUNT_NOT_FOUND')
        ->assertJsonPath('message', 'No encontramos la cuenta Nadie#X1')
        ->assertJsonMatchesDto(ErrorData::class);

    $this->actingAs($this->user)->getJson(lookup(['gameName' => 'Viajero', 'tagLine' => 'EUW']))
        ->assertNotFound()
        ->assertJsonPath('code', 'RIOT_ACCOUNT_NOT_FOUND')
        ->assertJsonPath('message', 'Esa cuenta no tiene invocador en Latinoamérica Norte (LA1)');

    expect(Player::count())->toBe(0);
});

it('answers 503 when Riot is down or our quota is exhausted', function (Throwable $e, string $code, ?int $retryAfter): void {
    $this->riot->failNext($e, 'accountByRiotId');

    $this->actingAs($this->user)->getJson(lookup())
        ->assertStatus(503)
        ->assertJsonPath('code', $code)
        ->assertJsonPath('retryAfter', $retryAfter)
        ->assertJsonMatchesDto(ErrorData::class);
})->with([
    'unavailable' => [new RiotUnavailable('500'), 'RIOT_UNAVAILABLE', null],
    'rate limited' => [new RiotRateLimited(12), 'RIOT_RATE_LIMITED', 12],
]);

it('validates the query with 422', function (): void {
    $this->actingAs($this->user)->getJson('/players/lookup?gameName=ab&tagLine=%23&platform=XX&queue=ARAM')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['gameName', 'tagLine', 'platform', 'queue']);
});

it('requires a session', function (): void {
    $this->getJson(lookup())->assertUnauthorized();
});

it('rate limits lookups to 30/min per user with an ErrorData 429', function (): void {
    QueueFacade::fake();

    foreach (range(1, 30) as $_) {
        $this->actingAs($this->user)->getJson(lookup())->assertOk();
    }

    $this->actingAs($this->user)->getJson(lookup())
        ->assertStatus(429)
        ->assertJsonPath('code', 'RATE_LIMITED')
        ->assertJsonMatchesDto(ErrorData::class)
        ->assertHeader('Retry-After');

    $this->actingAs(User::factory()->create())->getJson(lookup())->assertOk();
});
