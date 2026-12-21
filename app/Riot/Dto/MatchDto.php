<?php

declare(strict_types=1);

namespace App\Riot\Dto;

/** Internal (not contract): the slice of match-v5 MatchDto we use. */
final readonly class MatchDto
{
    /**
     * @param  array<string, array{win: bool, championId: int|null}>  $participants  keyed by puuid
     */
    public function __construct(
        public string $matchId,
        public int $queueId,
        /** Milliseconds since epoch. */
        public int $gameEndTimestamp,
        /** gameEndedInEarlySurrender: excluded from streaks. */
        public bool $remake,
        public array $participants,
    ) {}
}
