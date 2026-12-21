import type { ComponentProps, ReactNode } from 'react';

import Shell from './Shell';

type Props = Pick<ComponentProps<typeof Shell>, 'nav' | 'hero' | 'footer'> & { children: ReactNode };

/** Layout for public pages (landing, legal). Header shows "Entrar con Google" (AC-001-12). */
export default function GuestLayout({ nav, hero, footer, children }: Props) {
    return (
        <Shell nav={nav} hero={hero} footer={footer}>
            {children}
        </Shell>
    );
}
