import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import type { WidgetRenderData } from '@/types/generated';

import { Widget } from './Widget';

const base = {
    templateSlug: 'card',
    templateVersion: 1,
    config: {
        visibleFields: ['riot_id', 'rank'],
        colors: { text: '#FFFFFF', accent: '#C89B3C', background: '#000000', win: '#00FF00', loss: '#FF0000' },
        fontFamily: 'inter',
        size: 'md',
        align: 'left',
        transparentBackground: true,
        locale: 'es',
    },
    pollIntervalSeconds: 5,
    serverTime: '2026-11-15T18:30:00Z',
} satisfies Omit<WidgetRenderData, 'status' | 'variables'>;

describe('Widget (phase 0 placeholder)', () => {
    it('shows the status while there is no data', () => {
        render(<Widget data={{ ...base, status: 'pending', variables: null }} />);
        expect(screen.getByText('[pending]')).toBeTruthy();
    });
});
