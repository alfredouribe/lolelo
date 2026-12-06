import type { route as routeFn } from 'ziggy-js';

declare global {
    /** Injected by the `@routes` Blade directive (Ziggy). See specs/decisions.md D-15. */
    var route: typeof routeFn;
}

export {};
