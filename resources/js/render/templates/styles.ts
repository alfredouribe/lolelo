import type { CSSProperties } from 'react';

import type { FontFamily, TextAlign, WidgetConfigData, WidgetField, WidgetSize } from '@/types/generated';

/**
 * WidgetConfigData → root styles. Every template sizes itself in `em`, so `size` only changes
 * the root font-size (AC-004-18: sm 0.75 · md 1 · lg 1.5 · xl 2). Colors travel as CSS variables.
 */
export const SCALE: Record<WidgetSize, number> = { sm: 0.75, md: 1, lg: 1.5, xl: 2 };

export const BASE_FONT_PX = 16;

/** Self-hosted families (D-12, resources/css/widget-fonts.css) with system fallbacks. */
export const FONT_STACK: Record<FontFamily, string> = {
    inter: "'Inter', system-ui, sans-serif",
    montserrat: "'Montserrat', system-ui, sans-serif",
    poppins: "'Poppins', system-ui, sans-serif",
    roboto_mono: "'Roboto Mono', ui-monospace, monospace",
    bebas_neue: "'Bebas Neue', Impact, sans-serif",
};

export const JUSTIFY: Record<TextAlign, CSSProperties['justifyContent']> = {
    left: 'flex-start',
    center: 'center',
    right: 'flex-end',
};

export function rootStyle(config: WidgetConfigData): CSSProperties {
    const { colors } = config;

    return {
        '--w-text': colors.text,
        '--w-accent': colors.accent,
        '--w-bg': config.transparentBackground ? 'transparent' : colors.background,
        '--w-win': colors.win,
        '--w-loss': colors.loss,
        boxSizing: 'border-box',
        color: 'var(--w-text)',
        fontFamily: FONT_STACK[config.fontFamily],
        fontSize: `${BASE_FONT_PX * SCALE[config.size]}px`,
        lineHeight: 1.2,
        textAlign: config.align,
        fontVariantNumeric: 'tabular-nums',
    } as CSSProperties;
}

/** The surface (pill / card) that carries the background, unless transparentBackground. */
export function surfaceStyle(config: WidgetConfigData): CSSProperties {
    return config.transparentBackground
        ? { textShadow: '0 1px 2px rgba(0,0,0,.85), 0 0 1px rgba(0,0,0,.9)' }
        : { background: 'var(--w-bg)' };
}

export function isVisible(config: WidgetConfigData, field: WidgetField): boolean {
    return config.visibleFields.includes(field);
}

/** Visible fields in the user's order, restricted to the ones a template can place. */
export function orderedFields(config: WidgetConfigData, allowed: readonly WidgetField[]): WidgetField[] {
    return config.visibleFields.filter((f) => allowed.includes(f));
}

export const ellipsis: CSSProperties = {
    overflow: 'hidden',
    textOverflow: 'ellipsis',
    whiteSpace: 'nowrap',
    minWidth: 0,
};

/**
 * #RRGGBB[AA] → #RRGGBBAA with the given opacity (0..1) multiplied in. Plain hex instead of
 * color-mix(): OBS's embedded Chromium (CEF) is too old for it.
 */
export function withAlpha(hex: string, alpha: number): string {
    const rgb = hex.slice(1, 7);
    const base = hex.length === 9 ? parseInt(hex.slice(7, 9), 16) / 255 : 1;
    const a = Math.round(Math.min(1, Math.max(0, base * alpha)) * 255);
    return `#${rgb}${a.toString(16).padStart(2, '0')}`.toUpperCase();
}
