import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { createRoot, hydrateRoot } from 'react-dom/client';

import { resolvePage, title } from './inertia';

createInertiaApp({
    title,
    resolve: resolvePage,
    setup({ el, App, props }) {
        // CR-011: public pages arrive rendered by the SSR process; the rest render here.
        if (el.hasChildNodes()) hydrateRoot(el, <App {...props} />);
        else createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#9b5dff',
    },
});
