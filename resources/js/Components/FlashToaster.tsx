import { useEffect, useState } from 'react';

import { useT } from '@/i18n';
import type { FlashData } from '@/types/generated';

const AUTO_DISMISS_MS = 6000;

/**
 * Shows the backend flash (already translated). `role="status"` so screen readers announce it
 * without stealing focus. Each new flash re-opens the toast; it closes by itself or with the button.
 */
export default function FlashToaster({ flash }: { flash: FlashData }) {
    const t = useT();
    const [visible, setVisible] = useState<FlashData>(flash);

    useEffect(() => {
        setVisible(flash);

        if (!flash.success && !flash.error) {
            return;
        }

        const timer = window.setTimeout(() => setVisible({ success: null, error: null }), AUTO_DISMISS_MS);

        return () => window.clearTimeout(timer);
    }, [flash, flash.success, flash.error]);

    const messages = [
        visible.error ? { kind: 'error' as const, text: visible.error } : null,
        visible.success ? { kind: 'success' as const, text: visible.success } : null,
    ].filter((m) => m !== null);

    return (
        <div
            role="status"
            aria-live="polite"
            className="pointer-events-none fixed top-4 right-4 z-50 flex w-80 flex-col gap-2"
        >
            {messages.map((message) => (
                <div
                    key={message.kind}
                    data-kind={message.kind}
                    className={`pointer-events-auto flex items-start gap-3 rounded-lg px-4 py-3 text-sm shadow-lg ${
                        message.kind === 'error' ? 'bg-red-900 text-red-50' : 'bg-emerald-900 text-emerald-50'
                    }`}
                >
                    <p className="flex-1">{message.text}</p>
                    <button
                        type="button"
                        aria-label={t('flash.close')}
                        onClick={() => setVisible((v) => ({ ...v, [message.kind]: null }))}
                        className="opacity-70 hover:opacity-100"
                    >
                        ×
                    </button>
                </div>
            ))}
        </div>
    );
}
