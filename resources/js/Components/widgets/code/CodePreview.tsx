import { useEffect, useId, useMemo, useRef, useState } from 'react';

import { useT } from '@/i18n';
import { buildSrcdoc } from '@/render/custom/document';
import { CHECKER_BACKGROUND } from '@/render/view';
import type { CustomPreviewSample, CustomPreviewSource } from '@/types/generated';

import type { CodePreviewState } from './useCodePreview';

export const SIZE_PRESETS = [
    { id: '1920x1080', width: 1920, height: 1080 },
    { id: '600x200', width: 600, height: 200 },
    { id: '400x400', width: 400, height: 400 },
] as const;

export const SAMPLES: CustomPreviewSample[] = ['ranked', 'apex', 'unranked', 'losing'];

type Props = {
    preview: CodePreviewState;
    source: CustomPreviewSource;
    sample: CustomPreviewSample;
    onSource: (source: CustomPreviewSource) => void;
    onSample: (sample: CustomPreviewSample) => void;
    /** "Mi jugador" needs a valid Riot ID in the form (AC-007-08). */
    playerAvailable: boolean;
    disabled?: boolean;
};

const select = 'rounded-md border border-neutral-700 bg-neutral-900 px-2 py-1 text-xs text-neutral-200';

/**
 * Preview of the custom code (AC-007-07/08): the same sandboxed iframe document as OBS
 * (buildSrcdoc, AC-009-12), scaled to fit, on a checkerboard; the last valid preview stays with
 * "Desactualizada" while the code has errors.
 */
export default function CodePreview({
    preview,
    source,
    sample,
    onSource,
    onSample,
    playerAvailable,
    disabled = false,
}: Props) {
    const t = useT();
    const ids = { size: useId(), source: useId(), width: useId(), height: useId() };
    const [preset, setPreset] = useState<string>('600x200');
    const [free, setFree] = useState({ width: 800, height: 300 });
    const box = useRef<HTMLDivElement>(null);
    const [boxWidth, setBoxWidth] = useState(0);

    const size = preset === 'free' ? free : (SIZE_PRESETS.find((p) => p.id === preset) ?? SIZE_PRESETS[1]);
    const scale = boxWidth > 0 ? Math.min(1, boxWidth / size.width) : 1;

    useEffect(() => {
        const el = box.current;
        if (!el || typeof ResizeObserver === 'undefined') return;
        const observer = new ResizeObserver(([entry]) => setBoxWidth(entry?.contentRect.width ?? 0));
        observer.observe(el);
        return () => observer.disconnect();
    }, []);

    const srcdoc = useMemo(
        () => (preview.html !== null ? buildSrcdoc(preview.html, preview.css ?? '', window.location.origin) : null),
        [preview.html, preview.css],
    );

    let notice: string | null = null;
    if (preview.error?.status === 429 || preview.error?.error.code === 'RATE_LIMITED')
        notice = t('code.preview.rateLimited');
    else if (preview.error?.error.code === 'CUSTOM_CODE_DISABLED') notice = t('code.paused');
    else if (preview.error) notice = preview.error.error.message || t('code.preview.failed');

    return (
        <section className="flex flex-col gap-3" data-testid="code-preview">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="flex items-center gap-2 text-sm font-medium text-neutral-300">
                    {t('code.preview.title')}
                    {preview.outdated && (
                        <span
                            className="rounded bg-amber-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-amber-300"
                            data-testid="preview-outdated"
                        >
                            {t('code.preview.outdated')}
                        </span>
                    )}
                    {preview.loading && <span className="text-xs text-neutral-500">{t('code.preview.loading')}</span>}
                </h3>
                <div className="flex flex-wrap items-center gap-2">
                    <label htmlFor={ids.source} className="text-xs text-neutral-400">
                        {t('code.preview.source')}
                    </label>
                    <select
                        id={ids.source}
                        className={select}
                        disabled={disabled}
                        value={source === 'player' ? 'player' : sample}
                        onChange={(e) => {
                            if (e.target.value === 'player') onSource('player');
                            else {
                                onSource('sample');
                                onSample(e.target.value as CustomPreviewSample);
                            }
                        }}
                        data-testid="preview-source"
                    >
                        <option value="player" disabled={!playerAvailable}>
                            {t('code.preview.player')}
                        </option>
                        {SAMPLES.map((s) => (
                            <option key={s} value={s}>
                                {t('code.preview.sample')}: {t(`code.preview.sample.${s}`)}
                            </option>
                        ))}
                    </select>
                    <label htmlFor={ids.size} className="text-xs text-neutral-400">
                        {t('code.preview.size')}
                    </label>
                    <select id={ids.size} className={select} value={preset} onChange={(e) => setPreset(e.target.value)}>
                        {SIZE_PRESETS.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.width}×{p.height}
                            </option>
                        ))}
                        <option value="free">{t('code.preview.free')}</option>
                    </select>
                    {preset === 'free' && (
                        <>
                            <input
                                id={ids.width}
                                type="number"
                                min={50}
                                max={3840}
                                value={free.width}
                                aria-label={t('code.preview.width')}
                                onChange={(e) =>
                                    setFree((f) => ({ ...f, width: Math.max(50, Number(e.target.value) || 50) }))
                                }
                                className={`${select} w-20`}
                            />
                            <span className="text-xs text-neutral-500">×</span>
                            <input
                                id={ids.height}
                                type="number"
                                min={50}
                                max={2160}
                                value={free.height}
                                aria-label={t('code.preview.height')}
                                onChange={(e) =>
                                    setFree((f) => ({ ...f, height: Math.max(50, Number(e.target.value) || 50) }))
                                }
                                className={`${select} w-20`}
                            />
                        </>
                    )}
                </div>
            </div>

            <div ref={box} className="w-full overflow-hidden rounded-xl border border-neutral-800">
                <div style={{ height: size.height * scale, background: CHECKER_BACKGROUND }} className="relative">
                    {srcdoc !== null ? (
                        <iframe
                            title={t('code.preview.title')}
                            sandbox=""
                            srcDoc={srcdoc}
                            data-testid="preview-frame"
                            style={{
                                width: size.width,
                                height: size.height,
                                border: 0,
                                transform: `scale(${scale})`,
                                transformOrigin: 'top left',
                                background: 'transparent',
                                opacity: preview.outdated ? 0.6 : 1,
                            }}
                        />
                    ) : (
                        <p className="absolute inset-0 flex items-center justify-center p-4 text-center text-xs text-neutral-700">
                            {t('code.preview.empty')}
                        </p>
                    )}
                </div>
            </div>

            {notice && (
                <p role="status" className="text-xs text-amber-300">
                    {notice}
                </p>
            )}
        </section>
    );
}
