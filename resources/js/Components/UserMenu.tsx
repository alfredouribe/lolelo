import { Link } from '@inertiajs/react';
import { useEffect, useId, useRef, useState } from 'react';

import { useT } from '@/i18n';
import type { AuthUserData } from '@/types/generated';

import Avatar from './Avatar';

/** Header menu for a signed-in user: avatar + name → Perfil / Cerrar sesión (AC-001-12). */
export default function UserMenu({ user }: { user: AuthUserData }) {
    const t = useT();
    const [open, setOpen] = useState(false);
    const menuId = useId();
    const rootRef = useRef<HTMLDivElement>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const onPointerDown = (event: PointerEvent) => {
            if (!rootRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                buttonRef.current?.focus();
            }
        };

        document.addEventListener('pointerdown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('pointerdown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open]);

    return (
        <div ref={rootRef} className="relative">
            <button
                ref={buttonRef}
                type="button"
                aria-haspopup="menu"
                aria-expanded={open}
                aria-controls={menuId}
                aria-label={t('nav.userMenu')}
                onClick={() => setOpen((value) => !value)}
                className="flex items-center gap-2 rounded-full py-1 pr-3 pl-1 hover:bg-neutral-800 focus-visible:outline-2 focus-visible:outline-amber-500"
            >
                <Avatar name={user.name} url={user.avatarUrl} />
                <span className="max-w-40 truncate text-sm font-medium">{user.name}</span>
            </button>

            {open && (
                <div
                    id={menuId}
                    role="menu"
                    className="absolute right-0 z-20 mt-2 w-48 overflow-hidden rounded-lg border border-neutral-700 bg-neutral-900 py-1 shadow-xl"
                >
                    <Link
                        role="menuitem"
                        href={route('profile.edit')}
                        className="block px-4 py-2 text-sm hover:bg-neutral-800"
                        onClick={() => setOpen(false)}
                    >
                        {t('nav.profile')}
                    </Link>
                    <Link
                        role="menuitem"
                        href={route('logout')}
                        method="post"
                        as="button"
                        className="block w-full px-4 py-2 text-left text-sm hover:bg-neutral-800"
                    >
                        {t('nav.logout')}
                    </Link>
                </div>
            )}
        </div>
    );
}
