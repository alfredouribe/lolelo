/**
 * Test helpers: mock `@inertiajs/react` page props and the Ziggy `route()` global.
 * Usage (top of a test file):
 *   vi.mock('@inertiajs/react', () => import('@/test/inertia'));
 */
import { type AnchorHTMLAttributes, type ReactNode, useState } from 'react';
import { vi } from 'vitest';

import type { SharedPropsData } from '@/types/generated';

export const sharedProps = (overrides: Partial<SharedPropsData> = {}): SharedPropsData => ({
    appName: 'ShowmElo',
    locale: 'es',
    auth: { user: null },
    flash: { success: null, error: null },
    stubs: false,
    ...overrides,
});

let currentProps: SharedPropsData & Record<string, unknown> = sharedProps();

export function setPageProps(props: SharedPropsData & Record<string, unknown>): void {
    currentProps = props;
}

export const usePage = () => ({ props: currentProps, url: '/', component: 'Test' });

type LinkProps = AnchorHTMLAttributes<HTMLElement> & {
    href: string;
    method?: string;
    as?: string;
    children?: ReactNode;
};

export function Link({ href, method, as, children, type: _type, ...rest }: LinkProps) {
    if (as === 'button') {
        return (
            <button type="button" data-href={href} data-method={method} {...rest}>
                {children}
            </button>
        );
    }

    return (
        <a href={href} data-method={method} {...rest}>
            {children}
        </a>
    );
}

const knownRoutes: Record<string, string> = {
    'profile.edit': '/profile',
    logout: '/logout',
    'auth.google.redirect': '/auth/google/redirect',
    'players.lookup': '/players/lookup',
    dashboard: '/dashboard',
    'widgets.create': '/widgets/create',
    'widgets.store': '/widgets',
    'widgets.edit': '/widgets/{id}/edit',
    'widgets.update': '/widgets/{id}',
    'widgets.destroy': '/widgets/{id}',
    'widgets.sync': '/widgets/{id}/sync',
    'widgets.token.regenerate': '/widgets/{id}/token',
    'widgets.preview': '/widgets/preview',
    'widgets.revisions.show': '/widgets/{id}/revisions/{revision}',
    home: '/',
    'try.preview': '/try/preview',
    'locale.update': '/locale',
    'legal.terms': '/legal/terms',
    'legal.privacy': '/legal/privacy',
};

const routeMock = Object.assign((name?: string, param?: string | number | (string | number)[]) => {
    if (name === undefined) {
        return { has: (n: string) => n in knownRoutes };
    }
    const path = knownRoutes[name] ?? `/${name}`;
    if (param === undefined) return path;
    const [id, revision] = Array.isArray(param) ? param : [param];
    return path.replace('{id}', String(id)).replace('{revision}', String(revision));
}, {});

vi.stubGlobal('route', routeMock);

export const router = { post: vi.fn(), visit: vi.fn(), reload: vi.fn(), delete: vi.fn(), on: vi.fn(() => () => {}) };

/** Last form created by the useForm mock, to inspect submissions. */
export const formCalls = { post: vi.fn(), put: vi.fn(), patch: vi.fn(), delete: vi.fn() };

let formErrors: Record<string, string> = {};

export function setFormErrors(errors: Record<string, string>): void {
    formErrors = errors;
}

/** Minimal stateful useForm: data / setData (key, value | updater) / errors / isDirty / submit spies. */
export function useForm<T extends object>(initial: T) {
    const [defaults, setDefaultsState] = useState(initial);
    const [data, setDataState] = useState(initial);

    const setData = (keyOrUpdater: keyof T | ((d: T) => T), value?: unknown) => {
        if (typeof keyOrUpdater === 'function') setDataState(keyOrUpdater);
        else setDataState((d) => ({ ...d, [keyOrUpdater]: value }));
    };

    return {
        data,
        setData,
        errors: formErrors,
        processing: false,
        isDirty: JSON.stringify(data) !== JSON.stringify(defaults),
        setDefaults: () => setDefaultsState(data),
        reset: () => setDataState(defaults),
        clearErrors: () => {},
        post: (url: string, opts?: unknown) => formCalls.post(url, data, opts),
        put: (url: string, opts?: unknown) => formCalls.put(url, data, opts),
        patch: (url: string, opts?: unknown) => formCalls.patch(url, data, opts),
        delete: (url: string, opts?: unknown) => formCalls.delete(url, opts),
    };
}

export const Head = ({ title }: { title?: string }) => <title>{title}</title>;
