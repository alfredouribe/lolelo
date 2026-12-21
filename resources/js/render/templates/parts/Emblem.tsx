import { useState } from 'react';

import type { Tier } from '@/types/generated';

import { TIER_COLOR } from '../tiers';

type Props = {
    tier: Tier | null;
    url: string | null;
    label: string;
    /** Size in em. */
    size: number;
};

/** Ranked emblem image (Community Dragon) with an own-SVG fallback; unranked → outline. */
export function Emblem({ tier, url, label, size }: Props) {
    const [failed, setFailed] = useState(false);
    const box = { width: `${size}em`, height: `${size}em`, flex: 'none', display: 'block' } as const;

    if (tier !== null && url && !failed) {
        return <img src={url} alt={label} style={{ ...box, objectFit: 'contain' }} onError={() => setFailed(true)} />;
    }

    const color = tier !== null ? TIER_COLOR[tier] : 'currentColor';

    return (
        <svg viewBox="0 0 32 32" role="img" aria-label={label} style={box} data-part="emblem-fallback">
            <path
                d="M16 2 28 9v14l-12 7L4 23V9z"
                fill={tier !== null ? color : 'none'}
                fillOpacity={tier !== null ? 0.25 : 0}
                stroke={color}
                strokeOpacity={tier !== null ? 1 : 0.45}
                strokeWidth="2"
                strokeLinejoin="round"
            />
            {tier !== null && <path d="M16 9 22 12.5v7L16 23l-6-3.5v-7z" fill={color} />}
        </svg>
    );
}
