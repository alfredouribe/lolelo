import { useCallback, useSyncExternalStore } from 'react';

const supported = () => typeof window !== 'undefined' && typeof window.matchMedia === 'function';

/**
 * `window.matchMedia(query).matches`, live. false on the server and where matchMedia does not exist
 * (jsdom). The server value is used while hydrating, so SSR pages (CR-011) do not mismatch; React
 * re-renders with the real value right after.
 */
export function useMediaQuery(query: string): boolean {
    const subscribe = useCallback(
        (onChange: () => void) => {
            if (!supported()) return () => {};
            const list = window.matchMedia(query);
            list.addEventListener('change', onChange);
            return () => list.removeEventListener('change', onChange);
        },
        [query],
    );

    return useSyncExternalStore(
        subscribe,
        () => supported() && window.matchMedia(query).matches,
        () => false,
    );
}
