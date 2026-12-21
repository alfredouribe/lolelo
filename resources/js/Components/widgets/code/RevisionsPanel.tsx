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
        <section className="flex flex-col gap-2 rounded-xl border border-neutral-800 p-4" data-testid="revisions">
            <h3 className="text-sm font-medium text-neutral-300">{t('code.revisions')}</h3>
            {revisions.length === 0 ? (
                <p className="text-xs text-neutral-500">{t('code.revisionsEmpty')}</p>
            ) : (
                <ul className="flex max-h-56 flex-col divide-y divide-neutral-800 overflow-y-auto text-sm">
                    {revisions.map((revision) => (
                        <li key={revision.id} className="flex items-center justify-between gap-3 py-1.5">
                            <span className="text-neutral-300">
                                {relativeTime(revision.createdAt, locale)}
                                <span className="ml-2 text-xs text-neutral-500">
                                    {formatKb(revision.sizeBytes, locale)} KB
                                </span>
                            </span>
                            <button
                                type="button"
                                disabled={disabled || loading !== null}
                                onClick={() => void view(revision.id)}
                                className="rounded-md border border-neutral-700 px-2 py-0.5 text-xs hover:bg-neutral-800 disabled:opacity-50"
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
