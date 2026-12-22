import { type ReactNode, useEffect, useId, useRef } from 'react';

type Props = {
    open: boolean;
    title: string;
    children?: ReactNode;
    confirmLabel: string;
    cancelLabel: string;
    danger?: boolean;
    busy?: boolean;
    onConfirm: () => void;
    /** Cancel button, Esc or backdrop. */
    onCancel: () => void;
};

/** Native <dialog> with showModal(): focus trap and Esc for free (same pattern as DeleteAccountDialog). */
export default function ConfirmDialog({
    open,
    title,
    children,
    confirmLabel,
    cancelLabel,
    danger,
    busy,
    onConfirm,
    onCancel,
}: Props) {
    const ref = useRef<HTMLDialogElement>(null);
    const titleId = useId();

    useEffect(() => {
        const dialog = ref.current;
        if (!dialog) return;
        if (open && !dialog.open) dialog.showModal?.();
        else if (!open && dialog.open) dialog.close?.();
    }, [open]);

    return (
        <dialog
            ref={ref}
            aria-labelledby={titleId}
            onCancel={(e) => {
                e.preventDefault();
                onCancel();
            }}
            className="border-ink-700 bg-ink-900 text-ink-100 m-auto w-full max-w-md rounded-xl border p-6 backdrop:bg-black/70"
        >
            {open && (
                <div className="flex flex-col gap-4">
                    <h2 id={titleId} className="text-lg font-semibold">
                        {title}
                    </h2>
                    {children && <div className="text-ink-400 text-sm">{children}</div>}
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={onCancel}
                            className="text-ink-300 hover:bg-ink-800 rounded-lg px-4 py-2 text-sm"
                        >
                            {cancelLabel}
                        </button>
                        <button
                            type="button"
                            onClick={onConfirm}
                            disabled={busy}
                            className={`rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-50 ${
                                danger
                                    ? 'bg-red-600 text-white hover:bg-red-500'
                                    : 'bg-brand-500 text-ink-950 hover:bg-brand-400'
                            }`}
                        >
                            {confirmLabel}
                        </button>
                    </div>
                </div>
            )}
        </dialog>
    );
}
