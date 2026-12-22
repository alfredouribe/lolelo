import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { renderToString } from 'react-dom/server';
import { route as ziggyRoute } from 'ziggy-js';

import { resolvePage, title } from './inertia';

type ZiggyConfig = NonNullable<Parameters<typeof ziggyRoute>[3]>;

/**
 * CR-011: server rendering of the public pages (App\Inertia\PublicPagesSsrGateway decides which).
 * `route()` is a browser global from @routes; here it is rebuilt per request from the shared
 * `ziggy` prop, so links match what the browser would print.
 */
// Port: INERTIA_SSR_PORT (set by Supervisor, must match INERTIA_SSR_URL in .env), default 13714.
const port = Number(globalThis.process?.env.INERTIA_SSR_PORT) || 13714;

createServer(
    (page) =>
        createInertiaApp({
            page,
            render: renderToString,
            title,
            resolve: resolvePage,
            setup: ({ App, props }) => {
                const ziggy = (page.props as unknown as { ziggy: ZiggyConfig }).ziggy;
                globalThis.route = ((name?: string, params?: never, absolute?: boolean) =>
                    ziggyRoute(name as never, params, absolute, ziggy)) as typeof route;
                return <App {...props} />;
            },
        }),
    port,
);
