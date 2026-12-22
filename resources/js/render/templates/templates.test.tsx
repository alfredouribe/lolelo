import { render } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import type { TemplateSlug, WidgetConfigData, WidgetField, WidgetVariablesData } from '@/types/generated';

import { TEMPLATES } from '.';
import { SAMPLE_VARIABLES } from './samples';

const ALL_FIELDS: WidgetField[] = [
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
];

function config(overrides: Partial<WidgetConfigData> = {}): WidgetConfigData {
    return {
        visibleFields: ALL_FIELDS,
        colors: { text: '#F5F5F5', accent: '#C8AA6E', background: '#0A0A0FCC', win: '#3FB950', loss: '#F85149' },
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: false,
        locale: 'es',
        nameScale: 100,
        ...overrides,
    };
}

function mount(slug: TemplateSlug, variables: WidgetVariablesData, overrides: Partial<WidgetConfigData> = {}) {
    const Template = TEMPLATES[slug];
    const { container } = render(<Template config={config(overrides)} variables={variables} />);
    const part = (name: string) => container.querySelector(`[data-part="${name}"]`);
    return { container, part, root: container.firstElementChild as HTMLElement };
}

const SLUGS = Object.keys(TEMPLATES) as TemplateSlug[];

describe.each(SLUGS)('template %s', (slug) => {
    it.each(Object.entries(SAMPLE_VARIABLES))('matches the DOM snapshot with %s', (_, variables) => {
        expect(mount(slug, variables).container.innerHTML).toMatchSnapshot();
    });

    it('shows rank, LP, W/L and the streak for a ranked player (AC-004-18/19)', () => {
        const { part, container } = mount(slug, SAMPLE_VARIABLES.ranked);
        expect(part('rank')?.textContent).toBe('Platino II');
        expect(part('lp')?.textContent).toBe('57 LP');
        expect(part('wins_losses')?.textContent).toContain('120V');
        expect(part('wins_losses')?.textContent).toContain('98D');
        expect(part('streak')?.textContent).toMatch(/^3( |V)/);
        expect(container.querySelector('img[alt="Platino II"]')).toBeTruthy();
    });

    it('hides LP and shows "Sin clasificar" when unranked; no streak at 0 (AC-004-18)', () => {
        const { part, container } = mount(slug, SAMPLE_VARIABLES.unranked);
        expect(part('lp')).toBeNull();
        expect(part('streak')).toBeNull();
        expect(container.textContent).toContain('Sin clasificar');
    });

    it('prints Master+ without a division', () => {
        expect(mount(slug, SAMPLE_VARIABLES.master).part('rank')?.textContent).toBe('Maestro');
    });

    it('paints a losing streak with the loss color', () => {
        const streak = mount(slug, SAMPLE_VARIABLES.losingStreak).part('streak') as HTMLElement;
        expect(streak.style.color).toBe('var(--w-loss)');
        expect(streak.textContent).toContain('4');
    });

    it('hides the fields that are not listed (AC-004-18)', () => {
        const { part } = mount(slug, SAMPLE_VARIABLES.ranked, { visibleFields: ['rank'] });
        expect(part('rank')).toBeTruthy();
        for (const name of ['lp', 'wins_losses', 'winrate', 'streak', 'riot_id', 'level', 'queue_label']) {
            expect(part(name), name).toBeNull();
        }
    });

    it('applies colors, font, scale and transparency on the root', () => {
        const { root } = mount(slug, SAMPLE_VARIABLES.ranked, {
            size: 'xl',
            fontFamily: 'bebas_neue',
            align: 'center',
        });
        expect(root.style.fontSize).toBe('32px');
        expect(root.style.fontFamily).toContain('Bebas Neue');
        expect(root.style.getPropertyValue('--w-accent')).toBe('#C8AA6E');
        expect(root.style.getPropertyValue('--w-bg')).toBe('#0A0A0FCC');
        expect(root.style.justifyContent).toBe('center');

        const transparent = mount(slug, SAMPLE_VARIABLES.ranked, { transparentBackground: true }).root;
        expect(transparent.style.getPropertyValue('--w-bg')).toBe('transparent');
    });

    it('translates its own labels with config.locale (AC-004-19)', () => {
        const { part } = mount(slug, SAMPLE_VARIABLES.ranked, { locale: 'en' });
        expect(part('wins_losses')?.textContent).toContain('120W');
        expect(part('wins_losses')?.textContent).toContain('98L');
    });

    it('falls back to the own SVG emblem when there is no image', () => {
        const { container } = mount(slug, { ...SAMPLE_VARIABLES.ranked, emblem_url: null });
        expect(container.querySelector('[data-part="emblem-fallback"]')).toBeTruthy();
    });
});

describe('long names', () => {
    it('truncate with ellipsis instead of growing', () => {
        const long = {
            ...SAMPLE_VARIABLES.ranked,
            summoner_name: 'Supercalifragilistic',
            riot_id: 'Supercalifragilistic#LAN',
        };
        const el = mount('card', long).part('riot_id') as HTMLElement;
        expect(el.style.textOverflow).toBe('ellipsis');
        expect(el.title).toBe('Supercalifragilistic#LAN');
    });
});
