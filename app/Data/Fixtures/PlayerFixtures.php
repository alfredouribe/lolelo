<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\Platform;
use App\Data\Enums\WidgetStatus;
use App\Data\Players\PlayerData;
use App\Data\Players\PlayerLookupData;

/** Players followed by widgets (CR-002). */
final class PlayerFixtures
{
    public static function kaiser(): PlayerData
    {
        return new PlayerData(
            riotId: 'Kaiser#LAN',
            gameName: 'Kaiser',
            tagLine: 'LAN',
            platform: Platform::LA1,
            region: Platform::LA1->region(),
            level: 342,
            iconUrl: SharedFixtures::iconUrl(4568),
            lastSyncedAt: SharedFixtures::NOW,
            lastSyncError: null,
        );
    }

    public static function smurf(): PlayerData
    {
        return new PlayerData(
            riotId: 'KaiserSmurf#LAS',
            gameName: 'KaiserSmurf',
            tagLine: 'LAS',
            platform: Platform::LA2,
            region: Platform::LA2->region(),
            level: 87,
            iconUrl: SharedFixtures::iconUrl(1),
            lastSyncedAt: '2026-11-15T17:02:00Z',
            lastSyncError: null,
        );
    }

    /** players.lookup response. `case` picks the variables scenario (stub switch). */
    public static function lookup(string $case = 'ranked', WidgetStatus $status = WidgetStatus::Ok): PlayerLookupData
    {
        $variables = match ($case) {
            'master' => VariablesFixtures::master(),
            'unranked' => VariablesFixtures::unranked(),
            'losingStreak' => VariablesFixtures::losingStreak(),
            default => VariablesFixtures::ranked(),
        };

        return new PlayerLookupData(
            player: self::kaiser(),
            status: $status,
            variables: $status === WidgetStatus::Pending ? null : $variables,
        );
    }

    /** Same lookup, but for the Riot ID the user typed (stubs echo it back). */
    public static function withRiotId(PlayerLookupData $lookup, string $gameName, string $tagLine, Platform $platform): PlayerLookupData
    {
        $lookup->player->gameName = $gameName;
        $lookup->player->tagLine = $tagLine;
        $lookup->player->riotId = "{$gameName}#{$tagLine}";
        $lookup->player->platform = $platform;
        $lookup->player->region = $platform->region();

        if ($lookup->variables !== null) {
            $lookup->variables->summoner_name = $gameName;
            $lookup->variables->tag_line = $tagLine;
            $lookup->variables->riot_id = "{$gameName}#{$tagLine}";
        }

        return $lookup;
    }
}
