/**
 * `route(name)` if the route is registered, otherwise null. Some contract routes only exist once
 * their feature lands (e.g. `dashboard` with 004, `legal.*` with 006, Google with the end of 001);
 * in stub mode they all exist.
 */
export function routeIf(name: string): string | null {
    return route().has(name) ? route(name) : null;
}
