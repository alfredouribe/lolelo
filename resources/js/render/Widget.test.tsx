import { render } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import type { WidgetRenderData } from '@/types/generated';

import { SAMPLE_VARIABLES } from './templates/samples';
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

describe('Widget', () => {
    it('renders the template from the registry', () => {
        const { container } = render(<Widget data={{ ...base, status: 'ok', variables: SAMPLE_VARIABLES.ranked }} />);
        expect(container.querySelector('[data-template="card"]')).toBeTruthy();
    });

    it('renders an empty marker while there is no data', () => {
        const { container } = render(<Widget data={{ ...base, status: 'pending', variables: null }} />);
        expect(container.querySelector('[data-status="pending"]')).toBeTruthy();
    });
});
