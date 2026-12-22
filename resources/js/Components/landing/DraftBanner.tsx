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
            className="border-brand-500/40 bg-brand-500/10 mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3"
        >
            <div>
                <h2 className="text-brand-200 text-sm font-semibold">{t('dashboard.draftTitle')}</h2>
                <p className="text-ink-300 text-sm">{t('dashboard.draftBody', { riotId: draft.riotId })}</p>
            </div>
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => {
                        clearTryDraft();
                        setDraft(null);
                    }}
                    className="text-ink-300 hover:bg-ink-800 rounded-md px-3 py-1.5 text-sm"
                >
                    {t('dashboard.draftDiscard')}
                </button>
                <Link
                    href={`${route('widgets.create')}?draft=1`}
                    className="bg-brand-500 text-ink-950 hover:bg-brand-400 rounded-md px-3 py-1.5 text-sm font-semibold"
                >
                    {t('dashboard.draftContinue')}
                </Link>
            </div>
        </section>
    );
}
