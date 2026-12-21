import type { Locale } from '@/types/generated';

/** 12 700 bytes → "12,4" (es) / "12.4" (en), the size counter of AC-007-12. */
export function formatKb(bytes: number, locale: Locale): string {
    return new Intl.NumberFormat(locale, { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(bytes / 1024);
}
