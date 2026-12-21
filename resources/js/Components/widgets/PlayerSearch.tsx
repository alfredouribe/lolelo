import { useId } from 'react';

import { useT } from '@/i18n';
import type { LookupState } from '@/hooks/usePlayerLookup';
import { parseRiotId } from '@/lib/riotId';
import type { Platform, PlatformOptionData } from '@/types/generated';

type Props = {
    riotId: string;
    onRiotIdChange: (value: string) => void;
    platform: Platform;
    onPlatformChange: (value: Platform) => void;
    platforms: PlatformOptionData[];
    onSearch: () => void;
    state: LookupState;
    /** Server errors from saving (gameName / platform / riot). */
    errors: { gameName?: string; tagLine?: string; platform?: string; riot?: string };
};

/** Riot ID + server + Search; result card, errors and trust note (AC-004-20/21). */
export default function PlayerSearch({
    riotId,
    onRiotIdChange,
    platform,
    onPlatformChange,
    platforms,
    onSearch,
    state,
    errors,
}: Props) {
    const t = useT();
    const ids = { riotId: useId(), platform: useId(), riotIdError: useId(), hint: useId() };
    const loading = state.phase === 'loading';
    const outcome = state.phase === 'done' ? state.outcome : null;
    const platformLabel = platforms.find((p) => p.value === platform)?.label ?? platform;
    const valid = parseRiotId(riotId) !== null;

    let searchError: string | null = null;
    if (outcome?.kind === 'error') {
        if (outcome.status === 404)
            searchError = outcome.error.message || t('editor.notFound', { riotId, platform: platformLabel });
        else if (outcome.status === 429) searchError = t('editor.tooMany', { seconds: outcome.error.retryAfter ?? 60 });
        else searchError = t('editor.riotDown');
    } else if (outcome?.kind === 'invalid') {
        searchError = t('editor.riotIdInvalid');
    }

    const riotIdError = errors.gameName ?? errors.tagLine ?? searchError;

    const submit = (event: { preventDefault(): void }) => {
        event.preventDefault();
        if (valid) onSearch();
    };

    const player = outcome?.kind === 'ok' ? outcome.data.player : null;

    return (
        <div className="flex flex-col gap-3">
            {/* Not a <form>: it lives inside the editor form. Enter in the field triggers the search. */}
            <div className="flex flex-wrap items-end gap-2">
                <div className="flex min-w-48 flex-1 flex-col gap-1.5">
                    <label htmlFor={ids.riotId} className="text-sm font-medium">
                        {t('editor.riotId')}
                    </label>
                    <input
                        id={ids.riotId}
                        value={riotId}
                        placeholder={t('editor.riotIdPlaceholder')}
                        autoComplete="off"
                        spellCheck={false}
                        disabled={loading}
                        onChange={(e) => onRiotIdChange(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') submit(e);
                        }}
                        aria-invalid={riotIdError ? true : undefined}
                        aria-describedby={riotIdError ? ids.riotIdError : ids.hint}
                        className="rounded-lg border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
                    />
                </div>
                <div className="flex flex-col gap-1.5">
                    <label htmlFor={ids.platform} className="text-sm font-medium">
                        {t('editor.platform')}
                    </label>
                    <select
                        id={ids.platform}
                        value={platform}
                        disabled={loading}
                        onChange={(e) => onPlatformChange(e.target.value as Platform)}
                        aria-invalid={errors.platform ? true : undefined}
                        className="rounded-lg border border-neutral-700 bg-neutral-900 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none"
                    >
                        {platforms.map((p) => (
                            <option key={p.value} value={p.value}>
                                {p.label}
                            </option>
                        ))}
                    </select>
                </div>
                <button
                    type="button"
                    onClick={submit}
                    disabled={loading || !valid}
                    className="inline-flex items-center gap-2 rounded-lg border border-amber-500 px-4 py-2 text-sm font-semibold text-amber-300 hover:bg-amber-500/10 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {loading && (
                        <span
                            aria-hidden="true"
                            className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-amber-300 border-t-transparent"
                        />
                    )}
                    {loading ? t('editor.searching') : t('editor.search')}
                </button>
            </div>

            {riotIdError ? (
                <p id={ids.riotIdError} className="text-sm text-red-400">
                    {riotIdError}
                </p>
            ) : (
                <p id={ids.hint} className="text-xs text-neutral-500">
                    {t('editor.riotIdHint')}
                </p>
            )}
            {errors.platform && <p className="text-sm text-red-400">{errors.platform}</p>}
            {errors.riot && (
                <p role="alert" className="text-sm text-red-400">
                    {errors.riot}
                </p>
            )}

            {player && (
                <div
                    className="flex items-center gap-3 rounded-lg border border-neutral-800 bg-neutral-900/60 p-3"
                    data-testid="player-result"
                >
                    {player.iconUrl ? (
                        <img src={player.iconUrl} alt="" className="h-10 w-10 rounded-full" />
                    ) : (
                        <span aria-hidden="true" className="h-10 w-10 rounded-full bg-neutral-800" />
                    )}
                    <div className="text-sm">
                        <p className="font-semibold">
                            {player.gameName}
                            <span className="text-neutral-500">#{player.tagLine}</span>
                        </p>
                        <p className="text-xs text-neutral-400">
                            {platformLabel}
                            {player.level !== null && ` · ${t('editor.level', { level: player.level })}`}
                        </p>
                    </div>
                </div>
            )}

            <p className="flex items-start gap-2 text-xs text-neutral-400">
                <svg viewBox="0 0 16 16" aria-hidden="true" className="mt-0.5 h-3.5 w-3.5 shrink-0 fill-emerald-400">
                    <path d="M8 1 2 3.5v4C2 11 4.6 14.2 8 15c3.4-.8 6-4 6-7.5v-4zm-1 10L4.3 8.3l1.1-1.1L7 8.8l3.6-3.6 1.1 1.1z" />
                </svg>
                {t('editor.trust')}
            </p>
        </div>
    );
}
