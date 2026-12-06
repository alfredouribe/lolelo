import { Head, usePage } from '@inertiajs/react';

import type { SharedPropsData } from '@/types/generated';

/**
 * Rendered when an Inertia page component does not exist yet.
 * Shows the page name and its props (useful with APP_STUBS=true). Remove nothing here:
 * real pages simply take precedence once they exist in resources/js/Pages.
 */
export default function Placeholder() {
    const page = usePage<SharedPropsData & Record<string, unknown>>();
    const { ziggy: _ziggy, errors: _errors, ...props } = page.props as Record<string, unknown>;

    return (
        <>
            <Head title={page.component} />
            <main className="mx-auto max-w-4xl p-6 font-mono text-sm">
                {page.props.stubs && (
                    <p className="mb-4 rounded bg-amber-100 px-3 py-2 text-amber-900">
                        Datos de ejemplo (APP_STUBS=true)
                    </p>
                )}
                <h1 className="mb-2 text-lg font-bold">
                    Página pendiente: <code>{page.component}</code>
                </h1>
                <p className="mb-4 text-neutral-600">
                    Crea <code>resources/js/Pages/{page.component}.tsx</code> para reemplazar este marcador.
                </p>
                <pre className="overflow-x-auto rounded bg-neutral-100 p-4">{JSON.stringify(props, null, 2)}</pre>
            </main>
        </>
    );
}
