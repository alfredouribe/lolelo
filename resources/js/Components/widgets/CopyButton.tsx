import { useEffect, useState } from 'react';

import { useT } from '@/i18n';

/** Copies `text` to the clipboard and confirms in place, announced via aria-live (AC-004-01). */
export default function CopyButton({ text, className = '' }: { text: string; className?: string }) {
    const t = useT();
    const [state, setState] = useState<'idle' | 'copied' | 'failed'>('idle');

    useEffect(() => {
        if (state === 'idle') return;
        const timer = window.setTimeout(() => setState('idle'), 2500);
        return () => window.clearTimeout(timer);
    }, [state]);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(text);
            setState('copied');
        } catch {
            setState('failed');
        }
    };

    return (
        <button
            type="button"
            onClick={() => void copy()}
            className={`rounded-lg bg-amber-500 px-3 py-1.5 text-sm font-semibold text-neutral-950 hover:bg-amber-400 ${className}`}
        >
            <span aria-live="polite">
                {state === 'copied' ? t('copy.copied') : state === 'failed' ? t('copy.failed') : t('copy.copy')}
            </span>
        </button>
    );
}
