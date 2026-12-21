import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { setPageProps, sharedProps } from '@/test/inertia';
import type { PlayerData } from '@/types/generated';

import SyncStatus, { relativeTime } from '../SyncStatus';

vi.mock('@inertiajs/react', () => import('@/test/inertia'));

const player: PlayerData = {
    riotId: 'Kaiser#LAN',
    gameName: 'Kaiser',
    tagLine: 'LAN',
    platform: 'LA1',
    region: 'americas',
    level: 342,
    iconUrl: null,
    lastSyncedAt: null,
    lastSyncError: null,
};

describe('relativeTime', () => {
    const now = Date.parse('2026-12-20T12:00:00Z');

    it('formats minutes and hours in each locale', () => {
        expect(relativeTime('2026-12-20T11:58:00Z', 'en', now)).toBe('2 min. ago');
        expect(relativeTime('2026-12-20T09:00:00Z', 'en', now)).toBe('3 hr. ago');
        expect(relativeTime('2026-12-20T11:59:40Z', 'en', now)).toBe('now');
        expect(relativeTime('2026-12-20T11:58:00Z', 'es', now)).toMatch(/^hace 2 min/);
    });
});

describe('SyncStatus', () => {
    beforeEach(() => setPageProps(sharedProps()));

    it('shows when it was updated, or that there is no data yet', () => {
        const { rerender } = render(<SyncStatus player={player} locale="es" />);
        expect(screen.getByText('Aún sin datos de Riot')).toBeTruthy();

        rerender(<SyncStatus player={{ ...player, lastSyncedAt: new Date().toISOString() }} locale="es" />);
        expect(screen.getByText(/^Actualizado/)).toBeTruthy();
    });

    it('explains sync errors as an alert', () => {
        render(<SyncStatus player={{ ...player, lastSyncError: 'RIOT_ACCOUNT_NOT_FOUND' }} locale="es" />);

        expect(screen.getByRole('alert').textContent).toContain('No encontramos a Kaiser#LAN');
    });
});
