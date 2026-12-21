/**
 * Entry `render` — public widget for OBS (feature 005). Built separately with Preact
 * (vite.render.config.ts, D-05): budget ≤ 20 KB gz, hard limit 60 KB gz (C-PERF-1).
 * First paint from the embedded payload, no fetch (AC-005-01); then the poller (AC-005-02).
 */
import '../../css/widget-fonts.css';
import '../../css/render.css';

import { render } from 'preact';

import type { WidgetRenderData, WidgetVariablesData } from '@/types/generated';

import { startPoller } from './poller';
import { CHECKER_BACKGROUND, dataUrl, visibleVariables } from './view';
import { Widget } from './Widget';

const root = document.getElementById('widget');
const payload = document.getElementById('widget-data');

if (root && payload?.textContent) {
    let data = JSON.parse(payload.textContent) as WidgetRenderData;
    let lastKnown: WidgetVariablesData | null = data.variables;

    const paint = () => render(<Widget data={data} variables={visibleVariables(data, lastKnown)} />, root);

    if (new URLSearchParams(window.location.search).get('bg') === 'checker') {
        document.body.style.background = CHECKER_BACKGROUND;
        document.body.style.minHeight = '100vh';
    }

    paint();

    startPoller({
        url: dataUrl(window.location),
        templateVersion: data.templateVersion,
        firstDelaySeconds: data.pollIntervalSeconds,
        onData(next) {
            data = next;
            lastKnown = next.variables ?? lastKnown;
            paint();
        },
        onGone() {
            render(null, root);
        },
        reload() {
            window.location.reload();
        },
    });
}
