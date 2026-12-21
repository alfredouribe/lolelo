import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';

import Placeholder from './Pages/_Placeholder';

type PageModule = { default: ComponentType };

const appName = import.meta.env.VITE_APP_NAME ?? 'Laravel';

// Tests live next to the pages (__tests__): keep them out of the production bundle.
const pages = import.meta.glob<PageModule>(['./Pages/**/*.tsx', '!./Pages/**/__tests__/**']);

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    // Pages that do not exist yet (features not implemented) fall back to a placeholder
    // that prints the page name and its props, so stub routes are browsable from day one.
    resolve: async (name) => {
        const loader = pages[`./Pages/${name}.tsx`];
        if (!loader) {
            return Placeholder;
        }
        return (await loader()).default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#c89b3c',
    },
});
