import type { WidgetRenderData } from '@/types/generated';

import { TEMPLATES } from './templates';

/**
 * Picks the template from the registry (D-04). Feature 005 adds the poller and the
 * pending / unavailable / disabled presentation; for now non-ok states print nothing visible.
 */
export function Widget({ data }: { data: WidgetRenderData }) {
    const Template = data.templateSlug ? TEMPLATES[data.templateSlug] : null;

    if (!Template || !data.variables) {
        return <div data-status={data.status} />;
    }

    return <Template config={data.config} variables={data.variables} />;
}
