<?php

declare(strict_types=1);

namespace App\Riot;

use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use App\Riot\Contracts\RiotClient;
use App\Riot\Dto\AccountDto;
use App\Riot\Dto\LeagueEntryDto;
use App\Riot\Dto\MatchDto;
use App\Riot\Dto\SummonerDto;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Riot\RateLimiter\RiotRateLimiter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Real Riot API client. The key travels only in the X-Riot-Token header and never appears in
 * exception messages or logs (AC-003-14): errors are rethrown as domain exceptions built from
 * the status code and the path only.
 */
final class HttpRiotClient implements RiotClient
{
    public function __construct(
        private readonly RiotRateLimiter $limiter,
        private readonly string $apiKey,
        private readonly int $timeout = 5,
    ) {}

    public function accountByRiotId(RiotRegion $region, string $gameName, string $tagLine): AccountDto
    {
        $json = $this->get(
            $this->accountHost($region),
            'account-v1.by-riot-id',
            '/riot/account/v1/accounts/by-riot-id/'.rawurlencode($gameName).'/'.rawurlencode($tagLine),
        );

        return $this->account($json);
    }

    public function accountByPuuid(RiotRegion $region, string $puuid): AccountDto
    {
        $json = $this->get($this->accountHost($region), 'account-v1.by-puuid', '/riot/account/v1/accounts/by-puuid/'.rawurlencode($puuid));

        return $this->account($json);
    }

    public function summonerByPuuid(Platform $platform, string $puuid): SummonerDto
    {
        $json = $this->get(strtolower($platform->value), 'summoner-v4.by-puuid', '/lol/summoner/v4/summoners/by-puuid/'.rawurlencode($puuid));

        return new SummonerDto(
            puuid: (string) ($json['puuid'] ?? $puuid),
            profileIconId: (int) ($json['profileIconId'] ?? 0),
            summonerLevel: (int) ($json['summonerLevel'] ?? 0),
        );
    }

    public function leagueEntriesByPuuid(Platform $platform, string $puuid): array
    {
        $json = $this->get(strtolower($platform->value), 'league-v4.entries-by-puuid', '/lol/league/v4/entries/by-puuid/'.rawurlencode($puuid));

        return array_values(array_map(
            fn (array $e): LeagueEntryDto => new LeagueEntryDto(
                queueType: (string) ($e['queueType'] ?? ''),
                tier: (string) ($e['tier'] ?? ''),
                rank: (string) ($e['rank'] ?? ''),
                leaguePoints: (int) ($e['leaguePoints'] ?? 0),
                wins: (int) ($e['wins'] ?? 0),
                losses: (int) ($e['losses'] ?? 0),
            ),
            array_filter($json, 'is_array'),
        ));
    }

    public function matchIdsByPuuid(RiotRegion $region, string $puuid, int $queueId, int $count, ?int $startTime = null): array
    {
        $query = array_filter(['queue' => $queueId, 'count' => $count, 'startTime' => $startTime], fn ($v) => $v !== null);

        $json = $this->get($region->value, 'match-v5.ids-by-puuid', '/lol/match/v5/matches/by-puuid/'.rawurlencode($puuid).'/ids', $query);

        return array_values(array_map('strval', array_filter($json, 'is_string')));
    }

    public function match(RiotRegion $region, string $matchId): MatchDto
    {
        $json = $this->get($region->value, 'match-v5.match', '/lol/match/v5/matches/'.rawurlencode($matchId));
        /** @var array<string, mixed> $info */
        $info = is_array($json['info'] ?? null) ? $json['info'] : [];

        $participants = [];
        $remake = false;
        foreach (is_array($info['participants'] ?? null) ? $info['participants'] : [] as $p) {
            if (! is_array($p) || ! isset($p['puuid'])) {
                continue;
            }
            $participants[(string) $p['puuid']] = [
                'win' => (bool) ($p['win'] ?? false),
                'championId' => isset($p['championId']) ? (int) $p['championId'] : null,
            ];
            $remake = $remake || (bool) ($p['gameEndedInEarlySurrender'] ?? false);
        }

        return new MatchDto(
            matchId: $matchId,
            queueId: (int) ($info['queueId'] ?? 0),
            gameEndTimestamp: (int) ($info['gameEndTimestamp'] ?? $info['gameCreation'] ?? 0),
            remake: $remake,
            participants: $participants,
        );
    }

    /**
     * @param  array<string, int|string>  $query
     * @return array<mixed>
     *
     * @throws RiotNotFound
     * @throws RiotRateLimited
     * @throws RiotUnavailable
     */
    private function get(string $host, string $method, string $path, array $query = []): array
    {
        $this->limiter->reserve($host, $method);

        try {
            $response = Http::withHeaders(['X-Riot-Token' => $this->apiKey])
                ->acceptJson()
                ->timeout($this->timeout)
                ->get("https://{$host}.api.riotgames.com{$path}", $query);
        } catch (ConnectionException) {
            throw new RiotUnavailable("Riot timeout or connection error on {$method}.");
        }

        $this->limiter->recordLimits(
            $host,
            $method,
            $response->header('X-App-Rate-Limit') ?: null,
            $response->header('X-Method-Rate-Limit') ?: null,
            $response->header('X-App-Rate-Limit-Count') ?: null,
            $response->header('X-Method-Rate-Limit-Count') ?: null,
        );

        return $this->decode($response, $host, $method);
    }

    /** @return array<mixed> */
    private function decode(Response $response, string $host, string $method): array
    {
        $status = $response->status();

        if ($response->successful()) {
            $json = $response->json();

            if (! is_array($json)) {
                throw new RiotUnavailable("Riot sent an unexpected body on {$method}.");
            }

            return $json;
        }

        if ($status === 404) {
            throw new RiotNotFound("Riot 404 on {$method}.");
        }

        if ($status === 429) {
            $retryAfter = max(1, (int) ($response->header('Retry-After') ?: 1));
            $this->limiter->block($host, $method, $retryAfter, $response->header('X-Rate-Limit-Type') ?: null);

            throw new RiotRateLimited($retryAfter, "Riot 429 on {$method}.");
        }

        if (in_array($status, [401, 403], true)) {
            Log::error('Riot rejected the API key', ['status' => $status, 'method' => $method]);
        }

        throw new RiotUnavailable("Riot {$status} on {$method}.");
    }

    /** @param  array<mixed>  $json */
    private function account(array $json): AccountDto
    {
        return new AccountDto(
            puuid: (string) ($json['puuid'] ?? ''),
            gameName: (string) ($json['gameName'] ?? ''),
            tagLine: (string) ($json['tagLine'] ?? ''),
        );
    }

    /** account-v1 has no `sea` cluster: SEA players are served by `asia`. */
    private function accountHost(RiotRegion $region): string
    {
        return $region === RiotRegion::Sea ? RiotRegion::Asia->value : $region->value;
    }
}
