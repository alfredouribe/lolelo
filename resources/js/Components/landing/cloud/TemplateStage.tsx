import { OBS_SIZE, TEMPLATES } from '@/render/templates';

import type { DeckCard } from './deck';

type Props = { card: DeckCard; width: number; height: number; maxScale?: number };

/** A template centered and scaled to fit a fixed box (cloud tile and dialog preview). */
export default function TemplateStage({ card, width, height, maxScale = 1 }: Props) {
    const Template = TEMPLATES[card.template.slug];
    const natural = OBS_SIZE[card.template.slug];
    const fit = Math.min((width * 0.86) / natural.width, (height * 0.8) / natural.height, maxScale);

    return (
        <span className="relative block overflow-hidden" style={{ width, height }}>
            <span
                className="absolute top-1/2 left-1/2 block"
                style={{
                    width: 'max-content',
                    transform: `translate(-50%, -50%) scale(${fit})`,
                    transformOrigin: 'center',
                }}
            >
                <Template config={card.config} variables={card.variables} />
            </span>
        </span>
    );
}
