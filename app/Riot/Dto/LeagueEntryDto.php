<?php

declare(strict_types=1);

namespace App\Riot\Dto;

/** Internal (not contract): league-v4 LeagueEntryDTO, raw strings as Riot sends them. */
final readonly class LeagueEntryDto
{
    public function __construct(
        /** e.g. RANKED_SOLO_5x5 */
        public string $queueType,
        /** e.g. PLATINUM */
        public string $tier,
        /** I..IV */
        public string $rank,
        public int $leaguePoints,
        public int $wins,
        public int $losses,
    ) {}
}
