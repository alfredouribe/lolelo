import { type RefObject, useEffect, useState } from 'react';

/**
 * true once the element comes within `margin` of the viewport, and stays true. false on the server
 * and on the first client render (same markup for hydration, CR-011); true right away where
 * IntersectionObserver does not exist (jsdom).
 */
export function useNearViewport(ref: RefObject<Element | null>, margin = '600px'): boolean {
    const [near, setNear] = useState(false);

    useEffect(() => {
        const el = ref.current;
        if (near || !el) return;
        if (typeof IntersectionObserver !== 'function') {
            setNear(true);
            return;
        }
        const io = new IntersectionObserver(
            (entries) => {
                if (entries.some((e) => e.isIntersecting)) setNear(true);
            },
            { rootMargin: margin },
        );
        io.observe(el);
        return () => io.disconnect();
    }, [ref, margin, near]);

    return near;
}
