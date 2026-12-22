/**
 * Entry `render` — public widget for OBS (feature 005). Built separately with Preact
 * (vite.render.config.ts, D-05): budget ≤ 20 KB gz, hard limit 60 KB gz (C-PERF-1).
 * First paint from the embedded payload, no fetch (AC-005-01); then the poller (AC-005-02).
 */
import '../../css/widget-fonts.css';
import '../../css/render.css';

import { render } from 'preact';

import type { WidgetRenderData, WidgetVariablesData } from '@/types/generated';

import { startBrandFlip } from './brand';
import { CustomFrames } from './custom/frames';
import { startPoller } from './poller';
import { CHECKER_BACKGROUND, type CustomPaint, dataUrl, visibleCustom, visibleVariables } from './view';
import { Widget } from './Widget';

const root = document.getElementById('widget');
const payload = document.getElementById('widget-data');

if (root && payload?.textContent) {
    let data = JSON.parse(payload.textContent) as WidgetRenderData;
    let lastKnown: WidgetVariablesData | null = data.variables;

    // Custom code (007/009): sandboxed iframes instead of a template. The CSS only comes in this
    // first payload (render.data does not repeat it); a new code revision reloads the page.
    const isCustom = data.templateSlug === null;
    const css = data.customCss ?? '';
    const frames = isCustom ? new CustomFrames(root, window.location.origin) : null;
    let lastCustom: CustomPaint | null = null;

    const paint = () => {
        if (frames) {
            const custom = visibleCustom(data, lastCustom);
            root.dataset.status = data.status;
            if (custom) {
                lastCustom = custom;
                frames.show(custom.hash, custom.html, css);
            } else {
                frames.clear();
            }
            return;
        }
        render(<Widget data={data} variables={visibleVariables(data, lastKnown)} />, root);
    };

    if (new URLSearchParams(window.location.search).get('bg') === 'checker') {
        document.body.style.background = CHECKER_BACKGROUND;
        document.body.style.minHeight = '100vh';
    }

    paint();

    // CR-008: every few minutes the widget turns and shows the site name and host.
    startBrandFlip({
        root,
        brand: data.brand,
        custom: isCustom,
        config: () => (isCustom ? null : data.config),
        visible: () => (frames ? frames.shownHash !== null : root.firstElementChild !== null),
        reducedMotion:
            typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
    });

    startPoller({
        url: dataUrl(window.location),
        templateVersion: data.templateVersion,
        firstDelaySeconds: data.pollIntervalSeconds,
        onData(next) {
            // Switched between template and code: the page must start over (CSS, bundle path).
            if ((next.templateSlug === null) !== isCustom) {
                window.location.reload();
                return;
            }
            data = next;
            lastKnown = next.variables ?? lastKnown;
            paint();
        },
        onGone() {
            frames?.clear();
            render(null, root);
        },
        reload() {
            window.location.reload();
        },
    });
}
