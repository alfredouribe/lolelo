/**
 * Test helpers: mock `@inertiajs/react` page props and the Ziggy `route()` global.
 * Usage (top of a test file):
 *   vi.mock('@inertiajs/react', () => import('@/test/inertia'));
 */
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { vi } from 'vitest';

import type { SharedPropsData } from '@/types/generated';

export const sharedProps = (overrides: Partial<SharedPropsData> = {}): SharedPropsData => ({
    appName: 'lolelo',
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
};

const routeMock = Object.assign((name?: string) => {
    if (name === undefined) {
        return { has: (n: string) => n in knownRoutes };
    }
    return knownRoutes[name] ?? `/${name}`;
}, {});

vi.stubGlobal('route', routeMock);

export const router = { post: vi.fn(), visit: vi.fn(), reload: vi.fn() };
