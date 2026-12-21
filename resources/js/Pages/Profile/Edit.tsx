import { Head, useForm } from '@inertiajs/react';
import { type FormEvent, useId, useState } from 'react';

import Avatar from '@/Components/Avatar';
import { useT } from '@/i18n';
import AppLayout from '@/Layouts/AppLayout';
import type { ProfilePageData, ProfileUpdateData } from '@/types/generated';

import DeleteAccountDialog from './DeleteAccountDialog';

/** Page `Profile/Edit` (001: US-001-3, US-001-4). */
export default function Edit({ user, locales }: ProfilePageData) {
    const t = useT();
    const ids = { name: useId(), email: useId(), locale: useId(), nameError: useId(), localeError: useId() };
    const [deleting, setDeleting] = useState(false);
    const form = useForm<ProfileUpdateData>({ name: user.name, locale: user.locale });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(route('profile.update'), { preserveScroll: true });
    };

    const field =
        'rounded-lg border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none';

    return (
        <AppLayout>
            <Head title={t('profile.title')} />

            <div className="flex max-w-xl flex-col gap-10">
                <section className="flex flex-col gap-6">
                    <div className="flex items-center gap-4">
                        <Avatar name={user.name} url={user.avatarUrl} size={56} />
                        <div>
                            <h1 className="text-2xl font-bold">{t('profile.title')}</h1>
                            <p className="text-sm text-neutral-400">{t('profile.subtitle')}</p>
                        </div>
                    </div>

                    <form onSubmit={submit} className="flex flex-col gap-5" noValidate>
                        <div className="flex flex-col gap-1.5">
                            <label htmlFor={ids.name} className="text-sm font-medium">
                                {t('profile.name')}
                            </label>
                            <input
                                id={ids.name}
                                value={form.data.name}
                                maxLength={60}
                                required
                                onChange={(e) => form.setData('name', e.target.value)}
                                aria-invalid={form.errors.name ? true : undefined}
                                aria-describedby={form.errors.name ? ids.nameError : undefined}
                                className={field}
                            />
                            {form.errors.name && (
                                <p id={ids.nameError} className="text-sm text-red-400">
                                    {form.errors.name}
                                </p>
                            )}
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor={ids.email} className="text-sm font-medium">
                                {t('profile.email')}
                            </label>
                            <input
                                id={ids.email}
                                value={user.email}
                                readOnly
                                disabled
                                className={`${field} opacity-60`}
                            />
                            <p className="text-xs text-neutral-500">{t('profile.emailHint')}</p>
                        </div>

                        <div className="flex flex-col gap-1.5">
                            <label htmlFor={ids.locale} className="text-sm font-medium">
                                {t('profile.locale')}
                            </label>
                            <select
                                id={ids.locale}
                                value={form.data.locale}
                                onChange={(e) => form.setData('locale', e.target.value as ProfileUpdateData['locale'])}
                                aria-invalid={form.errors.locale ? true : undefined}
                                aria-describedby={form.errors.locale ? ids.localeError : undefined}
                                className={field}
                            >
                                {locales.map((locale) => (
                                    <option key={locale} value={locale}>
                                        {t(`locale.${locale}`)}
                                    </option>
                                ))}
                            </select>
                            {form.errors.locale && (
                                <p id={ids.localeError} className="text-sm text-red-400">
                                    {form.errors.locale}
                                </p>
                            )}
                        </div>

                        <div>
                            <button
                                type="submit"
                                disabled={form.processing || !form.isDirty}
                                className="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-neutral-950 hover:bg-amber-400 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {form.processing ? t('profile.saving') : t('profile.save')}
                            </button>
                        </div>
                    </form>
                </section>

                <section className="flex flex-col gap-3 rounded-xl border border-red-900/60 p-5">
                    <h2 className="font-semibold text-red-400">{t('danger.title')}</h2>
                    <p className="text-sm text-neutral-400">{t('danger.description')}</p>
                    <div>
                        <button
                            type="button"
                            onClick={() => setDeleting(true)}
                            className="rounded-lg border border-red-700 px-4 py-2 text-sm font-semibold text-red-300 hover:bg-red-950"
                        >
                            {t('danger.open')}
                        </button>
                    </div>
                </section>
            </div>

            <DeleteAccountDialog email={user.email} open={deleting} onClose={() => setDeleting(false)} />
        </AppLayout>
    );
}
