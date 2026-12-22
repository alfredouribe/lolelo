import { usePage } from '@inertiajs/react';
import { useState } from 'react';

import ConfirmDialog from '@/Components/ConfirmDialog';
import { useT } from '@/i18n';
import { OBS_SIZE, SCALE } from '@/render/templates';
import type { SharedPropsData, TemplateSlug, WidgetSize } from '@/types/generated';

import CopyButton from './CopyButton';

type Props = {
    url: string;
    /** Null for a custom-code widget: its iframe fills the whole Browser Source (AC-009-12). */
    slug: TemplateSlug | null;
    size: WidgetSize;
    /** AC-005-10: POST widgets.token.regenerate (after the confirmation here). */
    onRegenerate?: () => void;
    regenerating?: boolean;
};

/** Public URL + OBS Browser Source instructions with a size suggestion (AC-004-09). */
export default function ObsUrlPanel({ url, slug, size, onRegenerate, regenerating = false }: Props) {
    const t = useT();
    const { appName } = usePage<SharedPropsData>().props;
    const [confirming, setConfirming] = useState(false);
    // The render shows APP_NAME · host now and then (CR-008); the editor runs on that same host.
    const host = window.location.hostname.replace(/^www\./, '');
    const width = slug ? Math.round(OBS_SIZE[slug].width * SCALE[size]) : 1920;
    const height = slug ? Math.round(OBS_SIZE[slug].height * SCALE[size]) : 1080;

    return (
        <section
            className="border-brand-500/40 bg-brand-500/5 flex flex-col gap-3 rounded-xl border p-4"
            data-testid="obs-panel"
        >
            <h2 className="text-brand-300 text-sm font-semibold">{t('obs.title')}</h2>
            <div className="flex flex-wrap items-center gap-2">
                <input
                    readOnly
                    value={url}
                    aria-label={t('obs.title')}
                    onFocus={(e) => e.currentTarget.select()}
                    className="border-ink-700 bg-ink-950 min-w-0 flex-1 rounded-md border px-2 py-1.5 font-mono text-xs"
                />
                <CopyButton text={url} />
            </div>
            <ol className="text-ink-300 list-decimal space-y-1 pl-5 text-xs">
                <li>{t('obs.step1')}</li>
                <li>{t(slug ? 'obs.step2' : 'obs.step2Custom', { width, height })}</li>
                <li>{t('obs.step3')}</li>
            </ol>
            <p className="text-ink-400 text-xs">{t('obs.brand', { app: appName, host })}</p>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-ink-500 text-xs">{t('obs.private')}</p>
                {onRegenerate && (
                    <button
                        type="button"
                        onClick={() => setConfirming(true)}
                        disabled={regenerating}
                        className="border-ink-700 text-ink-300 hover:border-ink-500 rounded-md border px-2.5 py-1 text-xs hover:text-white disabled:opacity-50"
                    >
                        {regenerating ? t('obs.regenerating') : t('obs.regenerate')}
                    </button>
                )}
            </div>
            {onRegenerate && (
                <ConfirmDialog
                    open={confirming}
                    title={t('obs.regenerate_title')}
                    confirmLabel={t('obs.regenerate_confirm')}
                    cancelLabel={t('common.cancel')}
                    danger
                    onConfirm={() => {
                        setConfirming(false);
                        onRegenerate();
                    }}
                    onCancel={() => setConfirming(false)}
                >
                    {t('obs.regenerate_body')}
                </ConfirmDialog>
            )}
        </section>
    );
}
