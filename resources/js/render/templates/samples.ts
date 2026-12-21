import type { WidgetVariablesData } from '@/types/generated';

/**
 * Example variables mirroring app/Data/Fixtures/VariablesFixtures.php. Used by template tests and
 * by the editor preview when Riot data is unavailable ("Mostrando datos de ejemplo", AC-004-08).
 */
const ICON = (id: number) => `https://ddragon.leagueoflegends.com/cdn/16.22.1/img/profileicon/${id}.png`;
const EMBLEM = (tier: string) =>
    `https://raw.communitydragon.org/latest/plugins/rcp-fe-lol-static-assets/global/default/images/ranked-emblem/emblem-${tier}.png`;

const ranked: WidgetVariablesData = {
    summoner_name: 'Kaiser',
    tag_line: 'LAN',
    riot_id: 'Kaiser#LAN',
    level: 342,
    icon_url: ICON(4568),
    tier: 'PLATINUM',
    division: 'II',
    lp: 57,
    rank_label: 'Platino II',
    emblem_url: EMBLEM('platinum'),
    wins: 120,
    losses: 98,
    games: 218,
    winrate: 55.0,
    queue_label: 'Solo/Dúo',
    streak: 3,
    streak_type: 'win',
    session_wins: null,
    session_losses: null,
    session_lp_delta: null,
    updated_at: '2026-11-15T18:30:00Z',
};

export const SAMPLE_VARIABLES = {
    ranked,
    master: {
        ...ranked,
        summoner_name: 'ZetaMid',
        tag_line: 'LAS1',
        riot_id: 'ZetaMid#LAS1',
        level: 611,
        icon_url: ICON(6271),
        tier: 'MASTER',
        division: null,
        lp: 245,
        rank_label: 'Maestro',
        emblem_url: EMBLEM('master'),
        wins: 301,
        losses: 266,
        games: 567,
        winrate: 53.1,
        streak: -2,
        streak_type: 'loss',
    },
    unranked: {
        ...ranked,
        summoner_name: 'Nuevito',
        tag_line: '7777',
        riot_id: 'Nuevito#7777',
        level: 31,
        icon_url: ICON(29),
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
    },
    losingStreak: {
        ...ranked,
        tier: 'GOLD',
        division: 'I',
        lp: 12,
        rank_label: 'Oro I',
        emblem_url: EMBLEM('gold'),
        wins: 60,
        losses: 64,
        games: 124,
        winrate: 48.4,
        streak: -4,
        streak_type: 'loss',
    },
} satisfies Record<string, WidgetVariablesData>;
