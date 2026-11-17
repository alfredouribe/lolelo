<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\Division;
use App\Data\Enums\StreakType;
use App\Data\Enums\Tier;
use App\Data\Riot\WidgetVariablesData;

final class VariablesFixtures
{
    /** Typical ranked account on a win streak. */
    public static function ranked(): WidgetVariablesData
    {
        return new WidgetVariablesData(
            summoner_name: 'Kaiser',
            tag_line: 'LAN',
            riot_id: 'Kaiser#LAN',
            level: 342,
            icon_url: SharedFixtures::iconUrl(4568),
            tier: Tier::Platinum,
            division: Division::II,
            lp: 57,
            rank_label: 'Platino II',
            emblem_url: SharedFixtures::emblemUrl('PLATINUM'),
            wins: 120,
            losses: 98,
            games: 218,
            winrate: 55.0,
            queue_label: 'Solo/Dúo',
            streak: 3,
            streak_type: StreakType::Win,
            session_wins: null,
            session_losses: null,
            session_lp_delta: null,
            updated_at: SharedFixtures::NOW,
        );
    }

    /** Master+ has no division. */
    public static function master(): WidgetVariablesData
    {
        return new WidgetVariablesData(
            summoner_name: 'ZetaMid',
            tag_line: 'LAS1',
            riot_id: 'ZetaMid#LAS1',
            level: 611,
            icon_url: SharedFixtures::iconUrl(6271),
            tier: Tier::Master,
            division: null,
            lp: 245,
            rank_label: 'Maestro',
            emblem_url: SharedFixtures::emblemUrl('MASTER'),
            wins: 301,
            losses: 266,
            games: 567,
            winrate: 53.1,
            queue_label: 'Solo/Dúo',
            streak: -2,
            streak_type: StreakType::Loss,
            session_wins: null,
            session_losses: null,
            session_lp_delta: null,
            updated_at: SharedFixtures::NOW,
        );
    }

    /** Unranked in the selected queue. */
    public static function unranked(): WidgetVariablesData
    {
        return new WidgetVariablesData(
            summoner_name: 'Nuevito',
            tag_line: '7777',
            riot_id: 'Nuevito#7777',
            level: 31,
            icon_url: SharedFixtures::iconUrl(29),
            tier: null,
            division: null,
            lp: null,
            rank_label: 'Sin clasificar',
            emblem_url: null,
            wins: 0,
            losses: 0,
            games: 0,
            winrate: null,
            queue_label: 'Flexible',
            streak: 0,
            streak_type: null,
            session_wins: null,
            session_losses: null,
            session_lp_delta: null,
            updated_at: SharedFixtures::NOW,
        );
    }

    public static function losingStreak(): WidgetVariablesData
    {
        $v = self::ranked();
        $v->tier = Tier::Gold;
        $v->division = Division::I;
        $v->lp = 12;
        $v->rank_label = 'Oro I';
        $v->emblem_url = SharedFixtures::emblemUrl('GOLD');
        $v->wins = 60;
        $v->losses = 64;
        $v->games = 124;
        $v->winrate = 48.4;
        $v->streak = -4;
        $v->streak_type = StreakType::Loss;

        return $v;
    }
}
