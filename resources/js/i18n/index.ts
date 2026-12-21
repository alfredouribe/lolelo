import { usePage } from '@inertiajs/react';

import type { Locale, SharedPropsData } from '@/types/generated';

import en from './en';
import es, { type MessageKey, type Messages } from './es';

const dictionaries: Record<Locale, Messages> = { es, en };

export type TParams = Record<string, string | number>;
export type TFunction = (key: MessageKey, params?: TParams) => string;

/** Translate `key` for `locale`, replacing `:name` placeholders. Unknown locale → `es`. */
export function translate(locale: Locale, key: MessageKey, params: TParams = {}): string {
    const template = (dictionaries[locale] ?? dictionaries.es)[key];

    return Object.entries(params).reduce((text, [name, value]) => text.replaceAll(`:${name}`, String(value)), template);
}

export function makeT(locale: Locale): TFunction {
    return (key, params) => translate(locale, key, params);
}

/** `t()` bound to the shared `locale` prop, so a locale change re-renders the UI in the new language (AC-001-08). */
export function useT(): TFunction {
    const { locale } = usePage<SharedPropsData>().props;

    return makeT(locale);
}

export type { MessageKey };
