import type { Platform, Queue, TemplateSlug } from '@/types/generated';

/**
 * What the visitor tried on the landing, kept across the login (AC-006-07). sessionStorage only:
 * nothing is created automatically; the dashboard offers "Continuar donde quedaste".
 */
export type TryDraft = { riotId: string; platform: Platform; queue: Queue; templateSlug: TemplateSlug };

const KEY = 'showmelo.tryDraft';

function storage(): Storage | null {
    try {
        return window.sessionStorage;
    } catch {
        return null; // disabled storage (privacy mode)
    }
}

export function saveTryDraft(draft: TryDraft): void {
    storage()?.setItem(KEY, JSON.stringify(draft));
}

export function readTryDraft(): TryDraft | null {
    const raw = storage()?.getItem(KEY);
    if (!raw) return null;
    try {
        const value = JSON.parse(raw) as Partial<TryDraft>;
        return typeof value.riotId === 'string' &&
            typeof value.platform === 'string' &&
            typeof value.queue === 'string' &&
            typeof value.templateSlug === 'string'
            ? (value as TryDraft)
            : null;
    } catch {
        return null;
    }
}

export function clearTryDraft(): void {
    storage()?.removeItem(KEY);
}
