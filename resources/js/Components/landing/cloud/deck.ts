import type {
    Division,
    Locale,
    TemplateSlug,
    TemplateSummaryData,
    Tier,
    WidgetColorsData,
    WidgetConfigData,
    WidgetVariablesData,
} from '@/types/generated';

/**
 * The demo cards of the landing cloud (CR-003): the 4 real templates with made-up players of every
 * tier, both queues and a few color palettes. Built on the localized `sampleVariables` from the
 * server, so labels follow the visitor's language.
 */
export type DeckCard = {
    id: string;
    template: TemplateSummaryData;
    config: WidgetConfigData;
    variables: WidgetVariablesData;
};

const EMBLEM = (tier: Tier) =>
    `https://raw.communitydragon.org/latest/plugins/rcp-fe-lol-static-assets/global/default/images/ranked-mini-crests/${tier.toLowerCase()}.svg`;

const TIER_LABEL: Record<Locale, Record<Tier, string>> = {
    es: {
        IRON: 'Hierro',
        BRONZE: 'Bronce',
        SILVER: 'Plata',
        GOLD: 'Oro',
        PLATINUM: 'Platino',
        EMERALD: 'Esmeralda',
        DIAMOND: 'Diamante',
        MASTER: 'Maestro',
        GRANDMASTER: 'Gran Maestro',
        CHALLENGER: 'Retador',
    },
    en: {
        IRON: 'Iron',
        BRONZE: 'Bronze',
        SILVER: 'Silver',
        GOLD: 'Gold',
        PLATINUM: 'Platinum',
        EMERALD: 'Emerald',
        DIAMOND: 'Diamond',
        MASTER: 'Master',
        GRANDMASTER: 'Grandmaster',
        CHALLENGER: 'Challenger',
    },
};

const APEX: Tier[] = ['MASTER', 'GRANDMASTER', 'CHALLENGER'];

type Player = {
    name: string;
    tag: string;
    icon: number;
    tier: Tier;
    division: Division | null;
    lp: number;
    wins: number;
    losses: number;
    streak: number;
};

// Fictional players (no real accounts). Icon ids are base Data Dragon profile icons.
const PLAYERS: Player[] = [
    {
        name: 'Kaiser',
        tag: 'LAN',
        icon: 4568,
        tier: 'PLATINUM',
        division: 'II',
        lp: 57,
        wins: 120,
        losses: 98,
        streak: 3,
    },
    {
        name: 'ZetaMid',
        tag: 'LAS1',
        icon: 6271,
        tier: 'MASTER',
        division: null,
        lp: 245,
        wins: 301,
        losses: 266,
        streak: -2,
    },
    {
        name: 'LunaSupp',
        tag: 'MX1',
        icon: 588,
        tier: 'DIAMOND',
        division: 'IV',
        lp: 12,
        wins: 88,
        losses: 80,
        streak: 2,
    },
    { name: 'ElTanque', tag: 'LAN', icon: 23, tier: 'GOLD', division: 'I', lp: 91, wins: 64, losses: 61, streak: 4 },
    {
        name: 'NoFlash',
        tag: 'AR1',
        icon: 7,
        tier: 'EMERALD',
        division: 'III',
        lp: 40,
        wins: 142,
        losses: 130,
        streak: -1,
    },
    {
        name: 'RafaJungla',
        tag: 'CL1',
        icon: 12,
        tier: 'CHALLENGER',
        division: null,
        lp: 1184,
        wins: 410,
        losses: 322,
        streak: 5,
    },
    { name: 'Pixel', tag: 'LAS', icon: 29, tier: 'SILVER', division: 'II', lp: 23, wins: 40, losses: 44, streak: -3 },
    {
        name: 'Moka',
        tag: 'BR1',
        icon: 5367,
        tier: 'GRANDMASTER',
        division: null,
        lp: 612,
        wins: 255,
        losses: 210,
        streak: 2,
    },
    { name: 'Tito', tag: 'LAN', icon: 1, tier: 'BRONZE', division: 'I', lp: 75, wins: 30, losses: 33, streak: 1 },
    { name: 'Vela', tag: 'EUW', icon: 4834, tier: 'IRON', division: 'II', lp: 5, wins: 12, losses: 19, streak: -2 },
];

const PALETTES: Pick<WidgetColorsData, 'accent' | 'background'>[] = [
    { accent: '#9b5dff', background: '#0d0d14' },
    { accent: '#38bdf8', background: '#0b1220' },
    { accent: '#a78bfa', background: '#14111f' },
    { accent: '#34d399', background: '#0c1713' },
    { accent: '#fb7185', background: '#1a0f13' },
];

/** list[i] cycling; lists here are never empty. */
const at = <T>(list: readonly T[], i: number): T => list[i % list.length] as T;

/** A fixed selection of 8: with all 14 the cloud gets crowded (CR-006). */
const ORDER: TemplateSlug[] = ['card', 'clockwork', 'neon', 'abyss', 'esports', 'spectral', 'glass', 'circuit'];

export function buildDeck(
    templates: TemplateSummaryData[],
    base: WidgetVariablesData,
    locale: Locale,
    count: number,
): DeckCard[] {
    const bySlug = new Map(templates.map((t) => [t.slug, t]));
    const usable = ORDER.map((slug) => bySlug.get(slug)).filter((t): t is TemplateSummaryData => !!t);
    if (usable.length === 0) return [];

    return Array.from({ length: count }, (_, i) => {
        const template = at(usable, i);
        // Offsets keep the same player away from the same template.
        const player = at(PLAYERS, i * 3 + Math.floor(i / usable.length));
        const palette = at(PALETTES, i + Math.floor(i / 7));
        const flex = i % 5 === 4;
        const division = APEX.includes(player.tier) ? null : player.division;
        const games = player.wins + player.losses;

        return {
            id: `${template.slug}-${i}`,
            template,
            config: {
                ...template.defaultConfig,
                size: 'md',
                locale,
                transparentBackground: false,
                colors: { ...template.defaultConfig.colors, ...palette },
            },
            variables: {
                ...base,
                summoner_name: player.name,
                tag_line: player.tag,
                riot_id: `${player.name}#${player.tag}`,
                icon_url: base.icon_url?.replace(/\/\d+\.png$/, `/${player.icon}.png`) ?? null,
                tier: player.tier,
                division,
                lp: player.lp,
                rank_label: division
                    ? `${TIER_LABEL[locale][player.tier]} ${division}`
                    : TIER_LABEL[locale][player.tier],
                emblem_url: EMBLEM(player.tier),
                wins: player.wins,
                losses: player.losses,
                games,
                winrate: Math.round((player.wins / games) * 1000) / 10,
                queue_label: flex ? (locale === 'en' ? 'Flex' : 'Flexible') : base.queue_label,
                streak: player.streak,
                streak_type: player.streak > 0 ? 'win' : player.streak < 0 ? 'loss' : null,
            },
        };
    });
}
