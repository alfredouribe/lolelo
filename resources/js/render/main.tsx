/**
 * Entry `render` — public widget for OBS (feature 005). Built separately with Preact
 * (vite.render.config.ts, D-05): budget ≤ 20 KB gz, hard limit 60 KB gz (C-PERF-1).
 * Phase 0 skeleton: reads the embedded WidgetRenderData and prints a minimal widget.
 * Feature 005 replaces <Widget/> with the template registry + poller.
 */
import '../../css/widget-fonts.css';

import { render } from 'preact';

import type { WidgetRenderData } from '@/types/generated';

import { Widget } from './Widget';

const root = document.getElementById('widget');
const payload = document.getElementById('widget-data');

if (root && payload?.textContent) {
    const data = JSON.parse(payload.textContent) as WidgetRenderData;
    render(<Widget data={data} />, root);
}
