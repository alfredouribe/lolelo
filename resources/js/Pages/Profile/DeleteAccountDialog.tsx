import { useForm } from '@inertiajs/react';
import { type FormEvent, useEffect, useId, useRef } from 'react';

import { useT } from '@/i18n';
import type { ProfileDeleteData } from '@/types/generated';

type Props = { email: string; open: boolean; onClose: () => void };

/**
 * AC-001-09/10. Native <dialog> + showModal(): the rest of the page becomes inert (focus is trapped)
 * and Esc closes it. The confirm button stays disabled until the email matches exactly.
 */
export default function DeleteAccountDialog({ email, open, onClose }: Props) {
    const t = useT();
    const ref = useRef<HTMLDialogElement>(null);
    const titleId = useId();
    const inputId = useId();
    const errorId = useId();
    const form = useForm<ProfileDeleteData>({ confirmation: '' });

    useEffect(() => {
        const dialog = ref.current;
        if (!dialog) {
            return;
        }
        if (open && !dialog.open) {
            dialog.showModal?.();
        } else if (!open && dialog.open) {
            dialog.close?.();
        }
    }, [open]);

    const close = () => {
        form.reset();
        form.clearErrors();
        onClose();
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.delete(route('profile.destroy'), { preserveScroll: true });
    };

    return (
        <dialog
            ref={ref}
            aria-labelledby={titleId}
            onClose={close}
            onCancel={close}
            className="m-auto w-full max-w-md rounded-xl border border-neutral-700 bg-neutral-900 p-6 text-neutral-100 backdrop:bg-black/70"
        >
            <form onSubmit={submit} className="flex flex-col gap-4">
                <h2 id={titleId} className="text-lg font-semibold">
                    {t('danger.dialogTitle')}
                </h2>
                <p className="text-sm text-neutral-400">{t('danger.description')}</p>

                <label htmlFor={inputId} className="text-sm">
                    {t('danger.confirmLabel', { email })}
                </label>
                <input
                    id={inputId}
                    type="email"
                    autoComplete="off"
                    autoFocus
                    value={form.data.confirmation}
                    onChange={(e) => form.setData('confirmation', e.target.value)}
                    aria-invalid={form.errors.confirmation ? true : undefined}
                    aria-describedby={form.errors.confirmation ? errorId : undefined}
                    className="rounded-lg border border-neutral-700 bg-neutral-950 px-3 py-2 text-sm focus:border-red-500 focus:outline-none"
                />
                {form.errors.confirmation && (
                    <p id={errorId} className="text-sm text-red-400">
                        {form.errors.confirmation}
                    </p>
                )}

                <div className="mt-2 flex justify-end gap-3">
                    <button type="button" onClick={close} className="rounded-lg px-4 py-2 text-sm hover:bg-neutral-800">
                        {t('danger.cancel')}
                    </button>
                    <button
                        type="submit"
                        disabled={form.processing || form.data.confirmation !== email}
                        className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        {form.processing ? t('danger.deleting') : t('danger.confirm')}
                    </button>
                </div>
            </form>
        </dialog>
    );
}
