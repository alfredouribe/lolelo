import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import { useT } from '@/i18n';
import { clearTryDraft, readTryDraft, type TryDraft } from '@/lib/tryDraft';

/** Dashboard offer after the landing → login flow (AC-006-07). Nothing is created automatically. */
export default function DraftBanner({ canCreate }: { canCreate: boolean }) {
    const t = useT();
    const [draft, setDraft] = useState<TryDraft | null>(null);

    useEffect(() => setDraft(readTryDraft()), []);

    if (!draft || !canCreate) return null;

    return (
        <section
            data-testid="draft-banner"
            className="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3"
        >
            <div>
                <h2 className="text-sm font-semibold text-amber-200">{t('dashboard.draftTitle')}</h2>
                <p className="text-sm text-neutral-300">{t('dashboard.draftBody', { riotId: draft.riotId })}</p>
            </div>
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => {
                        clearTryDraft();
                        setDraft(null);
                    }}
                    className="rounded-md px-3 py-1.5 text-sm text-neutral-300 hover:bg-neutral-800"
                >
                    {t('dashboard.draftDiscard')}
                </button>
                <Link
                    href={`${route('widgets.create')}?draft=1`}
                    className="rounded-md bg-amber-500 px-3 py-1.5 text-sm font-semibold text-neutral-950 hover:bg-amber-400"
                >
                    {t('dashboard.draftContinue')}
                </Link>
            </div>
        </section>
    );
}
