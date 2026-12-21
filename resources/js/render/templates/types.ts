import type { WidgetConfigData, WidgetVariablesData } from '@/types/generated';

/**
 * Every template is a pure function of (config, variables): no Inertia, no UI libraries, no hooks
 * beyond React/Preact-compatible ones, so the render entry and the dashboard share it (D-04, D-05).
 */
export type TemplateProps = {
    config: WidgetConfigData;
    variables: WidgetVariablesData;
};
