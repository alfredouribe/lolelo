import { useEffect, useState } from 'react';

/** `window.matchMedia(query).matches`, live. false where matchMedia does not exist (jsdom). */
export function useMediaQuery(query: string): boolean {
    const get = () =>
        typeof window !== 'undefined' && typeof window.matchMedia === 'function' && window.matchMedia(query).matches;
    const [matches, setMatches] = useState(get);

    useEffect(() => {
        if (typeof window.matchMedia !== 'function') return;
        const list = window.matchMedia(query);
        const update = () => setMatches(list.matches);
        update();
        list.addEventListener('change', update);
        return () => list.removeEventListener('change', update);
    }, [query]);

    return matches;
}
