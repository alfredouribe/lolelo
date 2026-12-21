import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import { useT } from '@/i18n';

export const REFRESH_COOLDOWN_S = 60;

/** POST widgets.sync with a 60 s cooldown, mirroring the `widgets-sync` limiter (AC-003-10). */
export default function RefreshButton({ href }: { href: string }) {
    const t = useT();
    const [cooldown, setCooldown] = useState(0);

    useEffect(() => {
        if (cooldown <= 0) {
            return;
        }
        const timer = window.setTimeout(() => setCooldown((s) => s - 1), 1000);
        return () => window.clearTimeout(timer);
    }, [cooldown]);

    const refresh = () => {
        setCooldown(REFRESH_COOLDOWN_S);
        router.post(href, {}, { preserveScroll: true });
    };

    return (
        <button
            type="button"
            onClick={refresh}
            disabled={cooldown > 0}
            className="rounded-md px-2 py-1 text-xs text-neutral-300 hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-50"
        >
            {cooldown > 0 ? t('sync.refreshIn', { seconds: cooldown }) : t('sync.refresh')}
        </button>
    );
}
