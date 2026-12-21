<?php

declare(strict_types=1);

namespace App\Riot\Dto;

/** Internal (not contract): summoner-v4 SummonerDTO. */
final readonly class SummonerDto
{
    public function __construct(
        public string $puuid,
        public int $profileIconId,
        public int $summonerLevel,
    ) {}
}
