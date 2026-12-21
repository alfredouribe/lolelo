import type { ComponentType } from 'react';

import type { TemplateSlug } from '@/types/generated';

import { BadgeOnly } from './BadgeOnly';
import { Card } from './Card';
import { CompactLine } from './CompactLine';
import type { TemplateProps } from './types';
import { Vertical } from './Vertical';

/** slug → component. Shared by the render entry (005) and the editor preview (D-04). */
export const TEMPLATES: Record<TemplateSlug, ComponentType<TemplateProps>> = {
    'compact-line': CompactLine,
    card: Card,
    'badge-only': BadgeOnly,
    vertical: Vertical,
};

/** Suggested OBS Browser Source size at size "md" (multiplied by SCALE), for the OBS panel. */
export const OBS_SIZE: Record<TemplateSlug, { width: number; height: number }> = {
    'compact-line': { width: 560, height: 60 },
    card: { width: 320, height: 240 },
    'badge-only': { width: 200, height: 200 },
    vertical: { width: 180, height: 420 },
};

export type { TemplateProps } from './types';
export { SCALE } from './styles';
