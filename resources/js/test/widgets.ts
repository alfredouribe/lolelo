import type {
    PlayerData,
    TemplateSummaryData,
    WidgetConfigData,
    WidgetFormPageData,
    WidgetSummaryData,
} from '@/types/generated';

/** Frontend mirrors of WidgetFixtures / TemplateFixtures, for component tests. */
const colors = { text: '#F5F5F5', accent: '#C8AA6E', background: '#0A0A0FCC', win: '#3FB950', loss: '#F85149' };

export const configs: Record<TemplateSummaryData['slug'], WidgetConfigData> = {
    'compact-line': {
        visibleFields: ['emblem', 'rank', 'lp', 'wins_losses', 'winrate'],
        colors,
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: true,
        locale: 'es',
    },
    card: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'winrate', 'streak'],
        colors,
        fontFamily: 'montserrat',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    'badge-only': {
        visibleFields: ['emblem', 'lp'],
        colors,
        fontFamily: 'bebas_neue',
        size: 'lg',
        align: 'center',
        transparentBackground: true,
        locale: 'es',
    },
    vertical: {
        visibleFields: ['emblem', 'rank', 'lp', 'wins_losses', 'winrate', 'streak', 'queue_label'],
        colors,
        fontFamily: 'poppins',
        size: 'md',
        align: 'center',
        transparentBackground: true,
        locale: 'es',
    },
    // CR-005
    neon: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#E0F2FE', accent: '#22D3EE', background: '#0B1020E6', win: '#4ADE80', loss: '#F472B6' },
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    esports: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { ...colors, background: '#16181DF0' },
        fontFamily: 'montserrat',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    glass: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#F5F3FF', accent: '#A78BFA', background: '#1E1B4BCC', win: '#4ADE80', loss: '#FB7185' },
        fontFamily: 'poppins',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    split: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { ...colors, background: '#0F1520E6' },
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    // CR-006
    clockwork: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#F0E6D2', accent: '#38BDF8', background: '#14161CF0', win: '#4ADE80', loss: '#F87171' },
        fontFamily: 'montserrat',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    abyss: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#F3E8FF', accent: '#A855F7', background: '#0E0A1AF0', win: '#4ADE80', loss: '#F43F5E' },
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    stripes: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#E9E5FF', accent: '#F59E0B', background: '#0F1220F0', win: '#4ADE80', loss: '#F87171' },
        fontFamily: 'bebas_neue',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    forge: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#FDE8D7', accent: '#F97316', background: '#1A1412F0', win: '#86EFAC', loss: '#F87171' },
        fontFamily: 'montserrat',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    circuit: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#F5F5F5', accent: '#EF4444', background: '#0D0A0FF0', win: '#4ADE80', loss: '#F87171' },
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
    spectral: {
        visibleFields: ['icon', 'riot_id', 'emblem', 'rank', 'lp', 'wins_losses', 'streak'],
        colors: { text: '#E6FFFA', accent: '#2DD4BF', background: '#08141AF0', win: '#5EEAD4', loss: '#FB7185' },
        fontFamily: 'poppins',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
    },
};

export const templates: TemplateSummaryData[] = [
    {
        slug: 'compact-line',
        name: 'Línea compacta',
        description: null,
        version: 1,
        defaultConfig: configs['compact-line'],
    },
    { slug: 'card', name: 'Tarjeta', description: null, version: 1, defaultConfig: configs.card },
    { slug: 'badge-only', name: 'Solo emblema', description: null, version: 1, defaultConfig: configs['badge-only'] },
    { slug: 'vertical', name: 'Vertical', description: null, version: 1, defaultConfig: configs.vertical },
];

export const player: PlayerData = {
    riotId: 'Kaiser#LAN',
    gameName: 'Kaiser',
    tagLine: 'LAN',
    platform: 'LA1',
    region: 'americas',
    level: 342,
    iconUrl: null,
    lastSyncedAt: '2026-11-15T18:29:00Z',
    lastSyncError: null,
};

export const summary: WidgetSummaryData = {
    id: '9f1c2d3e-0000-4000-8000-000000000001',
    name: 'Overlay principal',
    mode: 'template',
    templateSlug: 'compact-line',
    templateName: 'Línea compacta',
    player,
    queue: 'RANKED_SOLO_5x5',
    isActive: true,
    publicUrl: 'https://render.lolelo.test/w/abc',
    lastViewedAt: null,
    updatedAt: '2026-11-14T22:05:00Z',
};

export function formPage(widget: boolean): WidgetFormPageData {
    return {
        widget: widget
            ? {
                  id: summary.id,
                  name: summary.name,
                  mode: 'template',
                  templateSlug: 'compact-line',
                  player,
                  queue: 'RANKED_SOLO_5x5',
                  config: configs['compact-line'],
                  customHtml: null,
                  customCss: null,
                  codeRevision: 0,
                  isActive: true,
                  publicUrl: summary.publicUrl,
                  createdAt: '2026-11-10T02:30:00Z',
                  updatedAt: '2026-11-14T22:05:00Z',
              }
            : null,
        templates,
        platforms: [
            { value: 'LA1', label: 'Latinoamérica Norte (LA1)', region: 'americas' },
            { value: 'KR', label: 'Corea (KR)', region: 'asia' },
        ],
        defaultPlatform: 'LA1',
        options: {
            queues: ['RANKED_SOLO_5x5', 'RANKED_FLEX_SR'],
            fields: [
                'icon',
                'riot_id',
                'level',
                'emblem',
                'rank',
                'lp',
                'wins_losses',
                'winrate',
                'streak',
                'queue_label',
            ],
            fonts: ['inter', 'montserrat', 'poppins', 'roboto_mono', 'bebas_neue'],
            sizes: ['sm', 'md', 'lg', 'xl'],
            aligns: ['left', 'center', 'right'],
            locales: ['es', 'en'],
        },
        limits: { maxWidgets: 20, widgetsCount: 1 },
        customCodeEnabled: true,
        starters: [
            {
                slug: 'compact-line',
                name: 'Línea compacta',
                html: '<div class="w">{{ rank_label }}</div>',
                css: '.w { color: #fff }',
            },
            {
                slug: 'card',
                name: 'Tarjeta',
                html: '<div class="card">{{ riot_id }}</div>',
                css: '.card { padding: 8px }',
            },
        ],
        revisions: [],
        templateVariables: [
            { name: 'rank_label', type: 'string', nullable: false, description: 'Rango', example: 'Oro I' },
        ],
        templateFilters: [{ name: 'upper', signature: 'upper', description: 'Mayúsculas', example: 'ORO I' }],
    };
}

const NAMES: Record<TemplateSummaryData['slug'], string> = {
    'compact-line': 'Línea compacta',
    card: 'Tarjeta',
    'badge-only': 'Solo emblema',
    vertical: 'Vertical',
    neon: 'Neón',
    esports: 'Esports',
    glass: 'Cristal',
    split: 'Modular',
    clockwork: 'Engranajes',
    abyss: 'Abismo',
    stripes: 'Franjas',
    forge: 'Forja',
    circuit: 'Circuito',
    spectral: 'Espectral',
};

/** All the system templates (CR-006), for screens that pick from the full list (landing cloud). */
export const allTemplates: TemplateSummaryData[] = (Object.keys(NAMES) as TemplateSummaryData['slug'][]).map(
    (slug) => ({
        slug,
        name: NAMES[slug],
        description: null,
        version: 1,
        defaultConfig: configs[slug],
    }),
);
