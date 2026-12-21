<?php

declare(strict_types=1);

namespace App\Stats;

use App\Data\Enums\Division;
use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use App\Data\Enums\StreakType;
use App\Data\Enums\Tier;
use App\Data\Riot\WidgetVariablesData;
use App\Support\Riot\DataDragon;
use Illuminate\Support\Facades\Log;

/** CachedStats + Locale → WidgetVariablesData (AC-003-12, BR-003-2). */
final class VariablesBuilder
{
    private const APEX = [Tier::Master, Tier::Grandmaster, Tier::Challenger];

    public function __construct(private readonly DataDragon $ddragon) {}

    public function build(CachedStats $stats, Queue $queue, Locale $locale): WidgetVariablesData
    {
        $tier = $this->tier($stats->tier);
        $division = $tier === null || in_array($tier, self::APEX, true) ? null : Division::tryFrom((string) $stats->division);
        $games = $stats->wins + $stats->losses;

        return new WidgetVariablesData(
            summoner_name: $stats->gameName,
            tag_line: $stats->tagLine,
            riot_id: "{$stats->gameName}#{$stats->tagLine}",
            level: $stats->level,
            icon_url: $stats->iconId !== null ? $this->ddragon->profileIconUrl($stats->iconId) : null,
            tier: $tier,
            division: $division,
            lp: $tier === null ? null : $stats->lp,
            rank_label: $this->rankLabel($tier, $division, $locale),
            emblem_url: $tier !== null ? $this->ddragon->emblemUrl($tier) : null,
            wins: $stats->wins,
            losses: $stats->losses,
            games: $games,
            winrate: $games > 0 ? round($stats->wins / $games * 100, 1) : null,
            queue_label: __("riot.queues.{$queue->value}", [], $locale->value),
            streak: $stats->streak,
            streak_type: match (true) {
                $stats->streak > 0 => StreakType::Win,
                $stats->streak < 0 => StreakType::Loss,
                default => null,
            },
            session_wins: null,
            session_losses: null,
            session_lp_delta: null,
            updated_at: $stats->syncedAt !== '' ? $stats->syncedAt : null,
        );
    }

    public function rankLabel(?Tier $tier, ?Division $division, Locale $locale): string
    {
        if ($tier === null) {
            return __('riot.unranked', [], $locale->value);
        }

        $label = __("riot.tiers.{$tier->value}", [], $locale->value);

        return $division !== null ? "{$label} {$division->value}" : $label;
    }

    /** Unknown future tiers are logged and treated as unranked until a CR (003 edge cases). */
    private function tier(?string $raw): ?Tier
    {
        if ($raw === null) {
            return null;
        }

        $tier = Tier::tryFrom($raw);
        if ($tier === null) {
            Log::error('Unknown Riot tier', ['tier' => $raw]);
        }

        return $tier;
    }
}
