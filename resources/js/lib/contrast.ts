/**
 * WCAG 2.x contrast ratio between two #RRGGBB[AA] colors (alpha ignored: the widget background
 * is composited over an unknown scene). Used for the < 3:1 warning (AC-004-12, C-A11Y-4).
 */
function channel(hex: string, offset: number): number {
    const c = parseInt(hex.slice(offset, offset + 2), 16) / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
}

function luminance(hex: string): number {
    return 0.2126 * channel(hex, 1) + 0.7152 * channel(hex, 3) + 0.0722 * channel(hex, 5);
}

export function contrastRatio(a: string, b: string): number {
    const la = luminance(a);
    const lb = luminance(b);
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
}

export const MIN_WIDGET_CONTRAST = 3;
