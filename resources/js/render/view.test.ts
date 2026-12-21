import { describe, expect, it } from 'vitest';

import type { WidgetRenderData, WidgetStatus } from '@/types/generated';

import { SAMPLE_VARIABLES } from './templates/samples';
import { dataUrl, visibleCustom, visibleVariables } from './view';

const data = (status: WidgetStatus, variables = SAMPLE_VARIABLES.ranked as WidgetRenderData['variables']) =>
    ({ status, variables }) as WidgetRenderData;

describe('visibleVariables', () => {
    const last = SAMPLE_VARIABLES.master;

    it('paints the response data when ok or stale', () => {
        expect(visibleVariables(data('ok'), last)).toBe(SAMPLE_VARIABLES.ranked);
        expect(visibleVariables(data('stale'), last)).toBe(SAMPLE_VARIABLES.ranked);
    });

    it('keeps the last painted data when unavailable', () => {
        expect(visibleVariables(data('unavailable', null), last)).toBe(last);
        expect(visibleVariables(data('unavailable', null), null)).toBeNull();
    });

    it('paints nothing while pending or disabled', () => {
        expect(visibleVariables(data('pending', null), last)).toBeNull();
        expect(visibleVariables(data('disabled', null), last)).toBeNull();
    });
});

describe('dataUrl', () => {
    it('appends /data and keeps the query string', () => {
        expect(dataUrl({ pathname: '/w/abc', search: '?status=pending' })).toBe('/w/abc/data?status=pending');
        expect(dataUrl({ pathname: '/w/abc/', search: '' })).toBe('/w/abc/data');
    });
});

describe('visibleCustom (AC-009-12)', () => {
    const custom = (status: WidgetStatus, html: string | null) =>
        ({ status, customHtml: html, customHash: html === null ? null : `h:${html}` }) as WidgetRenderData;
    const last = { hash: 'h:old', html: 'old' };

    it('paints the response html when ok or stale', () => {
        expect(visibleCustom(custom('ok', 'new'), last)).toEqual({ hash: 'h:new', html: 'new' });
        expect(visibleCustom(custom('stale', 'new'), last)).toEqual({ hash: 'h:new', html: 'new' });
    });

    it('keeps the last painted html when unavailable', () => {
        expect(visibleCustom(custom('unavailable', null), last)).toBe(last);
        expect(visibleCustom(custom('unavailable', 'new'), last)).toEqual({ hash: 'h:new', html: 'new' });
    });

    it('paints nothing while pending or disabled', () => {
        expect(visibleCustom(custom('pending', null), last)).toBeNull();
        expect(visibleCustom(custom('disabled', null), last)).toBeNull();
    });
});
