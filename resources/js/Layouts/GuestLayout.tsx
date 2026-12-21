import type { ReactNode } from 'react';

import Shell from './Shell';

/** Layout for public pages (landing, legal). Header shows "Entrar con Google" (AC-001-12). */
export default function GuestLayout({ children }: { children: ReactNode }) {
    return <Shell>{children}</Shell>;
}
