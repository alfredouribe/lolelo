<?php

declare(strict_types=1);

use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Riot\HttpRiotClient;
use App\Riot\RateLimiter\RiotRateLimiter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

const SECRET_KEY = 'RGAPI-00000000-secret-test-key';

beforeEach(function (): void {
    $this->client = new HttpRiotClient(app(RiotRateLimiter::class), SECRET_KEY, 5);
});

it('calls account-v1 with the key header, URL-encoding Unicode Riot IDs', function (): void {
    Http::fake(['americas.api.riotgames.com/*' => Http::response(['puuid' => 'p1', 'gameName' => 'Niño Ñ', 'tagLine' => 'LAN'])]);

    $account = $this->client->accountByRiotId(RiotRegion::Americas, 'Niño Ñ', 'LAN');

    expect($account->puuid)->toBe('p1')->and($account->gameName)->toBe('Niño Ñ');
    Http::assertSent(fn (Request $r) => $r->hasHeader('X-Riot-Token', SECRET_KEY)
        && str_contains($r->url(), '/riot/account/v1/accounts/by-riot-id/Ni%C3%B1o%20%C3%91/LAN'));
});

it('routes account-v1 for SEA through asia, match-v5 through sea', function (): void {
    Http::fake([
        'asia.api.riotgames.com/*' => Http::response(['puuid' => 'p1', 'gameName' => 'A', 'tagLine' => 'SG2']),
        'sea.api.riotgames.com/*' => Http::response(['SG2_1']),
    ]);

    $this->client->accountByPuuid(RiotRegion::Sea, 'p1');
    expect($this->client->matchIdsByPuuid(RiotRegion::Sea, 'p1', 420, 20, 1700000000))->toBe(['SG2_1']);

    Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://sea.api.riotgames.com/lol/match/v5/matches/by-puuid/p1/ids')
        && $r['queue'] === 420 && $r['count'] === 20 && $r['startTime'] === 1700000000);
});

it('maps summoner, league entries and match details', function (): void {
    Http::fake([
        'la1.api.riotgames.com/lol/summoner/*' => Http::response(['puuid' => 'p1', 'profileIconId' => 4568, 'summonerLevel' => 342]),
        'la1.api.riotgames.com/lol/league/*' => Http::response([
            ['queueType' => 'RANKED_SOLO_5x5', 'tier' => 'PLATINUM', 'rank' => 'II', 'leaguePoints' => 57, 'wins' => 120, 'losses' => 98],
        ]),
        'americas.api.riotgames.com/lol/match/v5/matches/LA1_9' => Http::response(['info' => [
            'queueId' => 420, 'gameEndTimestamp' => 1766232000000,
            'participants' => [
                ['puuid' => 'p1', 'win' => true, 'championId' => 157, 'gameEndedInEarlySurrender' => false],
                ['puuid' => 'p2', 'win' => false, 'championId' => 1, 'gameEndedInEarlySurrender' => false],
            ],
        ]]),
    ]);

    $summoner = $this->client->summonerByPuuid(Platform::LA1, 'p1');
    $entries = $this->client->leagueEntriesByPuuid(Platform::LA1, 'p1');
    $match = $this->client->match(RiotRegion::Americas, 'LA1_9');

    expect($summoner->summonerLevel)->toBe(342)
        ->and($entries[0]->tier)->toBe('PLATINUM')->and($entries[0]->leaguePoints)->toBe(57)
        ->and($match->queueId)->toBe(420)->and($match->remake)->toBeFalse()
        ->and($match->participants['p1'])->toBe(['win' => true, 'championId' => 157]);
});

it('maps HTTP errors to domain exceptions (AC-003-06/07/08)', function (int $status, string $exception): void {
    Http::fake(['*' => Http::response(['status' => ['message' => 'x']], $status, ['Retry-After' => '7'])]);

    expect(fn () => $this->client->summonerByPuuid(Platform::LA1, 'p1'))->toThrow($exception);
})->with([
    [404, RiotNotFound::class],
    [429, RiotRateLimited::class],
    [500, RiotUnavailable::class],
    [503, RiotUnavailable::class],
    [403, RiotUnavailable::class],
]);

it('honours Retry-After on 429 and blocks further calls', function (): void {
    Http::fake(['*' => Http::response([], 429, ['Retry-After' => '7', 'X-Rate-Limit-Type' => 'application'])]);

    expect(fn () => $this->client->summonerByPuuid(Platform::LA1, 'p1'))
        ->toThrow(fn (RiotRateLimited $e) => expect($e->retryAfter)->toBe(7));

    // Blocked locally: no second HTTP request.
    expect(fn () => $this->client->leagueEntriesByPuuid(Platform::LA1, 'p1'))->toThrow(RiotRateLimited::class);
    Http::assertSentCount(1);
});

it('treats timeouts as unavailable', function (): void {
    Http::fake(['*' => Http::failedConnection('cURL error 28 X-Riot-Token: '.SECRET_KEY)]);

    expect(fn () => $this->client->summonerByPuuid(Platform::LA1, 'p1'))->toThrow(RiotUnavailable::class);
});

it('never leaks the API key in exceptions or logs (AC-003-14)', function (): void {
    Log::spy();
    $messages = [];

    $scenarios = [
        fn () => Http::response(['status' => ['message' => 'Forbidden']], 403),
        fn () => Http::response([], 500),
        fn () => Http::response([], 404),
        fn () => Http::failedConnection('timeout X-Riot-Token: '.SECRET_KEY),
    ];

    foreach ($scenarios as $scenario) {
        Http::fake(['*' => $scenario]);
        try {
            $this->client->summonerByPuuid(Platform::LA1, 'p1');
        } catch (Throwable $e) {
            $messages[] = $e->getMessage().' '.$e->getTraceAsString();
        }
    }

    expect($messages)->toHaveCount(4);
    foreach ($messages as $message) {
        expect($message)->not->toContain(SECRET_KEY);
    }

    Log::shouldHaveReceived('error')->withArgs(fn (string $msg, array $ctx) => ! str_contains($msg.json_encode($ctx), SECRET_KEY));
});

it('records the rate limits Riot announces', function (): void {
    config(['riot.default_app_limits' => '1000:1']);
    Http::fake(['*' => Http::response(['puuid' => 'p1', 'profileIconId' => 1, 'summonerLevel' => 1], 200, ['X-Method-Rate-Limit' => '1:10', 'X-Method-Rate-Limit-Count' => '1:10'])]);

    $this->client->summonerByPuuid(Platform::LA1, 'p1');

    expect(fn () => $this->client->summonerByPuuid(Platform::LA1, 'p1'))->toThrow(RiotRateLimited::class);
    Http::assertSentCount(1);
});
