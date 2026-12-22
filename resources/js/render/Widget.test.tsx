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
        nameScale: 100,
    },
    pollIntervalSeconds: 5,
    serverTime: '2026-11-15T18:30:00Z',
    brand: { name: 'lolelo', host: 'lolelo.gg', everySeconds: 300, showSeconds: 3 },
    customHtml: null,
    customCss: null,
    customHash: null,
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

describe('Widget states (AC-005-04/14)', () => {
    it('paints the given variables instead of the response ones (unavailable keeps the last data)', () => {
        const { container } = render(
            <Widget data={{ ...base, status: 'unavailable', variables: null }} variables={SAMPLE_VARIABLES.ranked} />,
        );
        expect(container.querySelector('[data-template="card"]')).toBeTruthy();
    });

    it('paints nothing when disabled', () => {
        const { container } = render(<Widget data={{ ...base, status: 'disabled', variables: null }} />);
        expect(container.querySelector('[data-status="disabled"]')?.childElementCount).toBe(0);
    });

    it('aligns the widget inside the viewport by config.align', () => {
        const { container } = render(
            <Widget
                data={{
                    ...base,
                    config: { ...base.config, align: 'right' },
                    status: 'ok',
                    variables: SAMPLE_VARIABLES.ranked,
                }}
            />,
        );
        expect((container.firstElementChild as HTMLElement).style.justifyContent).toBe('flex-end');
    });
});
