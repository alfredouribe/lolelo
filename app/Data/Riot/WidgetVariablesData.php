<?php

declare(strict_types=1);

namespace App\Data\Riot;

use App\Data\Enums\Division;
use App\Data\Enums\StreakType;
use App\Data\Enums\Tier;
use Spatie\LaravelData\Data;

/**
 * Whitelisted template variables (brief §6). Keys are intentionally snake_case:
 * they are the public API of the template engine ({{session_wins}}). See C-CON-3.
 * All values are computed by the backend.
 */
final class WidgetVariablesData extends Data
{
    public function __construct(
        public string $summoner_name,
        public string $tag_line,
        public string $riot_id,
        public ?int $level,
        public ?string $icon_url,
        /** Null when unranked in this queue. */
        public ?Tier $tier,
        /** Null for MASTER+ or unranked. */
        public ?Division $division,
        public ?int $lp,
        /** Localized, e.g. "Platino IV", "Maestro", "Sin clasificar". */
        public string $rank_label,
        public ?string $emblem_url,
        public int $wins,
        public int $losses,
        public int $games,
        /** Percentage 0–100 with one decimal; null when games = 0. */
        public ?float $winrate,
        /** Localized, e.g. "Solo/Dúo". */
        public string $queue_label,
        /** Signed: +3 = three wins in a row, -2 = two losses. 0 when unknown. */
        public int $streak,
        public ?StreakType $streak_type,
        /** Phase 2 (feature 010). Always null in Phase 1. */
        public ?int $session_wins,
        public ?int $session_losses,
        public ?int $session_lp_delta,
        /** Last successful sync, ISO 8601 UTC. */
        public ?string $updated_at,
    ) {}
}
