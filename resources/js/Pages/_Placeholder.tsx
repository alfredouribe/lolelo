import { Head, usePage } from '@inertiajs/react';

import Shell from '@/Layouts/Shell';
import type { SharedPropsData } from '@/types/generated';

/**
 * Rendered when an Inertia page component does not exist yet.
 * Shows the page name and its props (useful with APP_STUBS=true) inside the common Shell,
 * so header navigation (user menu, logout) works on every stub page.
 * Real pages simply take precedence once they exist in resources/js/Pages.
 */
export default function Placeholder() {
    const page = usePage<SharedPropsData & Record<string, unknown>>();
    const shared = ['ziggy', 'errors', 'appName', 'locale', 'auth', 'flash', 'stubs'];
    const props = Object.fromEntries(Object.entries(page.props).filter(([key]) => !shared.includes(key)));

    return (
        <Shell>
            <Head title={page.component} />
            <div className="font-mono text-sm">
                <h1 className="mb-2 text-lg font-bold">
                    Página pendiente: <code>{page.component}</code>
                </h1>
                <p className="mb-4 text-neutral-400">
                    Crea <code>resources/js/Pages/{page.component}.tsx</code> para reemplazar este marcador.
                </p>
                <pre className="overflow-x-auto rounded bg-neutral-900 p-4">{JSON.stringify(props, null, 2)}</pre>
            </div>
        </Shell>
    );
}
