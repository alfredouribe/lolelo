import type { ComponentType } from 'react';

import type { TemplateSlug } from '@/types/generated';

import { Abyss } from './Abyss';
import { BadgeOnly } from './BadgeOnly';
import { Card } from './Card';
import { Circuit } from './Circuit';
import { Clockwork } from './Clockwork';
import { CompactLine } from './CompactLine';
import { Esports } from './Esports';
import { Forge } from './Forge';
import { Glass } from './Glass';
import { Neon } from './Neon';
import { Spectral } from './Spectral';
import { Split } from './Split';
import { Stripes } from './Stripes';
import type { TemplateProps } from './types';
import { Vertical } from './Vertical';

/** slug → component. Shared by the render entry (005) and the editor preview (D-04). */
export const TEMPLATES: Record<TemplateSlug, ComponentType<TemplateProps>> = {
    'compact-line': CompactLine,
    card: Card,
    'badge-only': BadgeOnly,
    vertical: Vertical,
    neon: Neon,
    esports: Esports,
    glass: Glass,
    split: Split,
    clockwork: Clockwork,
    abyss: Abyss,
    stripes: Stripes,
    forge: Forge,
    circuit: Circuit,
    spectral: Spectral,
};

/** Suggested OBS Browser Source size at size "md" (multiplied by SCALE), for the OBS panel. */
export const OBS_SIZE: Record<TemplateSlug, { width: number; height: number }> = {
    'compact-line': { width: 560, height: 60 },
    card: { width: 320, height: 240 },
    'badge-only': { width: 200, height: 200 },
    vertical: { width: 180, height: 420 },
    neon: { width: 600, height: 130 },
    esports: { width: 620, height: 130 },
    glass: { width: 560, height: 120 },
    split: { width: 640, height: 130 },
    clockwork: { width: 680, height: 150 },
    abyss: { width: 680, height: 150 },
    stripes: { width: 660, height: 140 },
    forge: { width: 680, height: 150 },
    circuit: { width: 660, height: 150 },
    spectral: { width: 680, height: 150 },
};

export type { TemplateProps } from './types';
export { SCALE } from './styles';
