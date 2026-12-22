import type { ComponentType } from 'react';

import Placeholder from './Pages/_Placeholder';

type PageModule = { default: ComponentType };

const appName = import.meta.env.VITE_APP_NAME ?? 'Laravel';

// Tests live next to the pages (__tests__): keep them out of the production bundle.
const pages = import.meta.glob<PageModule>(['./Pages/**/*.tsx', '!./Pages/**/__tests__/**']);

/** Shared by the browser entry (app.tsx) and the SSR entry (ssr.tsx, CR-011). */
export const title = (page: string) => (page ? `${page} · ${appName}` : appName);

/**
 * Pages that do not exist yet (features not implemented) fall back to a placeholder that prints the
 * page name and its props, so stub routes are browsable from day one.
 */
export async function resolvePage(name: string): Promise<ComponentType> {
    const loader = pages[`./Pages/${name}.tsx`];
    return loader ? (await loader()).default : Placeholder;
}
