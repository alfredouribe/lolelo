<?php

declare(strict_types=1);

namespace App\Riot\Contracts;

use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use App\Riot\Dto\AccountDto;
use App\Riot\Dto\LeagueEntryDto;
use App\Riot\Dto\MatchDto;
use App\Riot\Dto\SummonerDto;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;

/**
 * Riot API (BR-003-4: HttpRiotClient in the app, FakeRiotClient in tests — CI never calls Riot).
 * Every method may throw RiotRateLimited or RiotUnavailable.
 *
 * @throws RiotRateLimited
 * @throws RiotUnavailable
 */
interface RiotClient
{
    /**
     * account-v1 by Riot ID.
     *
     * @throws RiotNotFound
     */
    public function accountByRiotId(RiotRegion $region, string $gameName, string $tagLine): AccountDto;

    /**
     * account-v1 by puuid (current Riot ID, BR-003-5).
     *
     * @throws RiotNotFound
     */
    public function accountByPuuid(RiotRegion $region, string $puuid): AccountDto;

    /**
     * summoner-v4 by puuid.
     *
     * @throws RiotNotFound when the account has no summoner on that platform
     */
    public function summonerByPuuid(Platform $platform, string $puuid): SummonerDto;

    /**
     * league-v4 entries by puuid (all ranked queues; unranked queues are absent).
     *
     * @return list<LeagueEntryDto>
     */
    public function leagueEntriesByPuuid(Platform $platform, string $puuid): array;

    /**
     * match-v5 ids, newest first.
     *
     * @return list<string>
     */
    public function matchIdsByPuuid(RiotRegion $region, string $puuid, int $queueId, int $count, ?int $startTime = null): array;

    /**
     * match-v5 detail.
     *
     * @throws RiotNotFound
     */
    public function match(RiotRegion $region, string $matchId): MatchDto;
}
