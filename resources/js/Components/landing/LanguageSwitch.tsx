import { router, usePage } from '@inertiajs/react';

import { useT } from '@/i18n';
import { routeIf } from '@/lib/routes';
import type { Locale, SharedPropsData } from '@/types/generated';

/** Each language in its own name, so it is found whatever language the page is in. */
const OPTIONS: { locale: Locale; label: string }[] = [
    { locale: 'es', label: 'Español' },
    { locale: 'en', label: 'English' },
];

/** Landing language selector for guests (CR-007): POST locale.update stores the cookie. */
export default function LanguageSwitch() {
    const t = useT();
    const { locale, auth } = usePage<SharedPropsData>().props;
    const url = routeIf('locale.update');
    if (auth.user || !url) return null;

    const pick = (next: Locale) => {
        if (next === locale) return;
        router.post(
            url,
            { locale: next },
            { preserveScroll: true, onSuccess: () => document.documentElement.setAttribute('lang', next) },
        );
    };

    return (
        <div role="group" aria-label={t('landing.language')} className="flex items-center gap-2">
            {OPTIONS.map(({ locale: option, label }, i) => (
                <span key={option} className="flex items-center gap-2">
                    {i > 0 && <span aria-hidden="true">·</span>}
                    <button
                        type="button"
                        lang={option}
                        aria-pressed={option === locale}
                        onClick={() => pick(option)}
                        className={
                            option === locale
                                ? 'font-semibold text-neutral-100'
                                : 'cursor-pointer hover:text-neutral-200 hover:underline'
                        }
                    >
                        {label}
                    </button>
                </span>
            ))}
        </div>
    );
}
