/**
 * Riot ID input → parts, with the contract rules of PlayerLookupQueryData / WidgetUpsertData:
 * trim, split on the LAST "#", gameName 3–16 chars, tagLine 2–5 letters/numbers (AC-004-20).
 * The backend normalizes again; this only gives instant feedback.
 */
export type RiotIdParts = { gameName: string; tagLine: string };

const TAG = /^[\p{L}\p{N}]{2,5}$/u;

/** Splits without validating ("Kaiser # LAN " → Kaiser / LAN). No "#" → empty tag. */
export function splitRiotId(input: string): RiotIdParts {
    const value = input.trim();
    const at = value.lastIndexOf('#');
    if (at === -1) {
        return { gameName: value, tagLine: '' };
    }
    return { gameName: value.slice(0, at).trim(), tagLine: value.slice(at + 1).trim() };
}

/** Valid parts, or null. */
export function parseRiotId(input: string): RiotIdParts | null {
    const parts = splitRiotId(input);
    const length = [...parts.gameName].length;
    return length >= 3 && length <= 16 && TAG.test(parts.tagLine) ? parts : null;
}

export function formatRiotId({ gameName, tagLine }: RiotIdParts): string {
    return tagLine ? `${gameName}#${tagLine}` : gameName;
}
