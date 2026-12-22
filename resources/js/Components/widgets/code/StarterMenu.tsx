import { useState } from 'react';

import ConfirmDialog from '@/Components/ConfirmDialog';
import { useT } from '@/i18n';
import type { CodeStarterData } from '@/types/generated';

type Props = {
    starters: CodeStarterData[];
    /** Whether the editor has content: then ask before replacing it (AC-007-09). */
    hasContent: boolean;
    onPick: (starter: CodeStarterData) => void;
    disabled?: boolean;
    /** Big cards (empty editor) or a compact menu (toolbar). */
    variant?: 'cards' | 'menu';
};

/** "Empezar desde template" (AC-007-09). */
export default function StarterMenu({ starters, hasContent, onPick, disabled = false, variant = 'menu' }: Props) {
    const t = useT();
    const [pending, setPending] = useState<CodeStarterData | null>(null);

    const pick = (starter: CodeStarterData) => {
        if (hasContent) setPending(starter);
        else onPick(starter);
    };

    return (
        <>
            {variant === 'cards' ? (
                <div
                    className="border-ink-700 flex flex-col gap-3 rounded-xl border border-dashed p-5"
                    data-testid="starter-cards"
                >
                    <p className="text-ink-300 text-sm">{t('code.startersEmpty')}</p>
                    <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        {starters.map((starter) => (
                            <button
                                key={starter.slug}
                                type="button"
                                disabled={disabled}
                                onClick={() => pick(starter)}
                                className="border-ink-700 hover:border-brand-500 hover:text-brand-300 rounded-lg border px-3 py-2 text-sm disabled:opacity-50"
                            >
                                {starter.name}
                            </button>
                        ))}
                    </div>
                </div>
            ) : (
                <label className="text-ink-400 flex items-center gap-2 text-xs">
                    {t('code.starters')}
                    <select
                        value=""
                        disabled={disabled}
                        onChange={(e) => {
                            const starter = starters.find((s) => s.slug === e.target.value);
                            if (starter) pick(starter);
                        }}
                        className="border-ink-700 bg-ink-900 text-ink-200 rounded-md border px-2 py-1 text-xs"
                        data-testid="starter-select"
                    >
                        <option value="">—</option>
                        {starters.map((starter) => (
                            <option key={starter.slug} value={starter.slug}>
                                {starter.name}
                            </option>
                        ))}
                    </select>
                </label>
            )}
            <ConfirmDialog
                open={pending !== null}
                title={t('code.replaceTitle')}
                confirmLabel={t('code.replaceConfirm')}
                cancelLabel={t('common.cancel')}
                onConfirm={() => {
                    if (pending) onPick(pending);
                    setPending(null);
                }}
                onCancel={() => setPending(null)}
            >
                {t('code.replaceText')}
            </ConfirmDialog>
        </>
    );
}
