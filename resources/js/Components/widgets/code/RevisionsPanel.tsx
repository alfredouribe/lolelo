import { usePage } from '@inertiajs/react';
import { useState } from 'react';

import { relativeTime } from '@/Components/SyncStatus';
import { useT } from '@/i18n';
import { fetchRevision } from '@/lib/customPreview';
import type { CodeRevisionData, CodeRevisionSummaryData, SharedPropsData } from '@/types/generated';

import { formatKb } from './format';

type Props = {
    widgetId: string | null;
    revisions: CodeRevisionSummaryData[];
    /** Loads the code into the editor, without saving (AC-007-14). */
    onLoad: (revision: CodeRevisionData) => void;
    disabled?: boolean;
};

/** "Versiones" (AC-007-14): newest first, relative date and size; "Ver" loads one into the editor. */
export default function RevisionsPanel({ widgetId, revisions, onLoad, disabled = false }: Props) {
    const t = useT();
    const { locale } = usePage<SharedPropsData>().props;
    const [loading, setLoading] = useState<number | null>(null);
    const [failed, setFailed] = useState(false);

    const view = async (id: number) => {
        if (!widgetId) return;
        setLoading(id);
        setFailed(false);
        const revision = await fetchRevision(widgetId, id);
        setLoading(null);
        if (revision) onLoad(revision);
        else setFailed(true);
    };

    return (
        <section className="border-ink-800 flex flex-col gap-2 rounded-xl border p-4" data-testid="revisions">
            <h3 className="text-ink-300 text-sm font-medium">{t('code.revisions')}</h3>
            {revisions.length === 0 ? (
                <p className="text-ink-500 text-xs">{t('code.revisionsEmpty')}</p>
            ) : (
                <ul className="divide-ink-800 flex max-h-56 flex-col divide-y overflow-y-auto text-sm">
                    {revisions.map((revision) => (
                        <li key={revision.id} className="flex items-center justify-between gap-3 py-1.5">
                            <span className="text-ink-300">
                                {relativeTime(revision.createdAt, locale)}
                                <span className="text-ink-500 ml-2 text-xs">
                                    {formatKb(revision.sizeBytes, locale)} KB
                                </span>
                            </span>
                            <button
                                type="button"
                                disabled={disabled || loading !== null}
                                onClick={() => void view(revision.id)}
                                className="border-ink-700 hover:bg-ink-800 rounded-md border px-2 py-0.5 text-xs disabled:opacity-50"
                            >
                                {loading === revision.id ? '…' : t('code.revisionView')}
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {failed && (
                <p role="alert" className="text-xs text-red-400">
                    {t('code.revisionFailed')}
                </p>
            )}
        </section>
    );
}
