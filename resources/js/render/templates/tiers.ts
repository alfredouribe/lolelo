import type { Tier } from '@/types/generated';

/** Fallback emblem colors when the remote emblem image is missing or fails to load. */
export const TIER_COLOR: Record<Tier, string> = {
    IRON: '#7A6C68',
    BRONZE: '#B07548',
    SILVER: '#A4AFBA',
    GOLD: '#D9AE53',
    PLATINUM: '#4CC1B1',
    EMERALD: '#34C27A',
    DIAMOND: '#7896FF',
    MASTER: '#B65BDC',
    GRANDMASTER: '#E35454',
    CHALLENGER: '#F4CF5A',
};
