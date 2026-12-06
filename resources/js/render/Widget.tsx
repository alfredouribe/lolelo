import type { WidgetRenderData } from '@/types/generated';

/**
 * Phase 0 placeholder. Written with the React-compatible API (no Preact-only features)
 * so the dashboard can import the same components (D-04, D-05).
 */
export function Widget({ data }: { data: WidgetRenderData }) {
    const v = data.variables;

    return (
        <div style={{ color: data.config.colors.text, fontFamily: 'sans-serif' }}>
            {v ? `${v.riot_id} · ${v.rank_label}` : `[${data.status}]`}
        </div>
    );
}
