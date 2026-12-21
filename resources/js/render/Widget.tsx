import type { WidgetRenderData, WidgetVariablesData } from '@/types/generated';

import { TEMPLATES } from './templates';
import { JUSTIFY } from './templates/styles';

interface Props {
    data: WidgetRenderData;
    /** What to paint (see view.ts visibleVariables); defaults to the response's own data. */
    variables?: WidgetVariablesData | null;
}

/**
 * Template from the registry (D-04), aligned in the viewport by config.align and sized by its
 * content (AC-005-14). Nothing visible without data; data-status is there to debug (AC-005-04).
 */
export function Widget({ data, variables = data.variables }: Props) {
    const Template = data.templateSlug ? TEMPLATES[data.templateSlug] : null;

    return (
        <div data-status={data.status} style={{ display: 'flex', justifyContent: JUSTIFY[data.config.align] }}>
            {Template && variables ? <Template config={data.config} variables={variables} /> : null}
        </div>
    );
}
