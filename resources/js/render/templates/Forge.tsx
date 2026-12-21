import type { CSSProperties } from 'react';

import { Deco, Shape, ThemedLayout, chamfer, chamferRing } from './parts/Themed';
import { withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Fixed material: stone, with joints between the blocks (CR-006). */
const STONE =
    'repeating-linear-gradient(90deg, transparent 0 2.4em, rgba(0,0,0,.65) 2.4em 2.5em), linear-gradient(180deg, #7A7068 0%, #4A423C 45%, #2E2824 100%)';
const STONE_BLOCK = 'linear-gradient(180deg, #857A70, #4A423C 60%, #2E2824)';
const CUT = 0.6;
const RING = 0.55;

/** A carved rune: strokes drawn with gradients, so no font is needed. */
function rune(accent: string, variant: number): CSSProperties {
    const line = (angle: number) =>
        `linear-gradient(${angle}deg, transparent calc(50% - 0.06em), ${accent} calc(50% - 0.06em) calc(50% + 0.06em), transparent calc(50% + 0.06em))`;
    const stem = `linear-gradient(${accent}, ${accent}) 50% 50% / 0.12em 100% no-repeat`;
    const strokes = [
        [stem, line(45)],
        [stem, line(-45), line(45)],
        [line(60), line(-60)],
    ][variant % 3];

    return {
        width: '0.75em',
        height: '0.95em',
        background: (strokes ?? []).join(', '),
        filter: `drop-shadow(0 0 0.15em ${accent})`,
    };
}

/**
 * Forja (CR-006, AC-004-26): a ring of stone blocks with blocks sticking out, runes carved in the
 * accent, and embers: a glow along the base, cracks of lava and a few sparks.
 */
export function Forge(props: TemplateProps) {
    const { accent } = props.config.colors;
    const block = (style: CSSProperties) => <Shape style={style} clip={chamfer(0.18)} fill={STONE_BLOCK} />;
    const spark = (right: string, top: string, size: number) => (
        <Deco
            style={{
                right,
                top,
                width: `${size}em`,
                height: `${size}em`,
                borderRadius: '50%',
                background: '#FFE7B0',
                boxShadow: `0 0 0.3em 0.08em ${accent}`,
            }}
        />
    );

    return (
        <ThemedLayout
            {...props}
            slug="forge"
            padding="1em 1.5em 1em 1.4em"
            margin="1em 0.6em 0.9em 0.6em"
            nameStyle={{ textShadow: '0 0.08em 0.15em rgba(0,0,0,.9)' }}
            decor={
                <>
                    {/* Ember glow under the base. */}
                    <Deco
                        style={{
                            left: '8%',
                            right: '4%',
                            bottom: '-0.9em',
                            height: '1.8em',
                            background: `radial-gradient(ellipse at 50% 60%, ${withAlpha(accent, 0.75)}, transparent 70%)`,
                        }}
                    />
                    <Deco style={{ inset: 0, clipPath: chamfer(CUT), background: 'var(--w-bg)' }} />
                    <Deco style={{ inset: 0, clipPath: chamferRing(CUT, RING), background: STONE }} />
                    {/* Lava cracks along the bottom stones. */}
                    <Deco
                        style={{
                            left: '12%',
                            right: '10%',
                            bottom: '0.12em',
                            height: '0.18em',
                            background: `repeating-linear-gradient(90deg, ${accent} 0 1.2em, transparent 1.2em 1.7em, ${withAlpha(accent, 0.7)} 1.7em 2.3em, transparent 2.3em 3.4em)`,
                            filter: `drop-shadow(0 0 0.2em ${accent})`,
                        }}
                    />
                    {/* Blocks sticking out of the frame. */}
                    {block({ left: '4%', top: '-0.55em', width: '2.6em', height: '0.95em' })}
                    {block({ left: '36%', top: '-0.4em', width: '1.8em', height: '0.7em' })}
                    {block({ right: '12%', top: '-0.65em', width: '2.9em', height: '1em' })}
                    {block({ left: '-0.45em', top: '28%', width: '0.9em', height: '1.4em' })}
                    {block({ right: '-0.4em', bottom: '22%', width: '0.85em', height: '1.3em' })}
                    {block({ left: '22%', bottom: '-0.45em', width: '2.2em', height: '0.8em' })}
                    {/* Runes. */}
                    <Deco style={{ ...rune(accent, 0), left: '0.05em', top: '0.5em' }} />
                    <Deco style={{ ...rune(accent, 1), left: '0.05em', bottom: '0.45em' }} />
                    <Deco style={{ ...rune(accent, 2), left: 'calc(4% + 0.9em)', top: '-0.45em' }} />
                    <Deco style={{ ...rune(accent, 1), right: 'calc(12% + 1em)', top: '-0.5em' }} />
                    {spark('6%', '-1em', 0.16)}
                    {spark('9%', '-0.6em', 0.1)}
                    {spark('3%', '-0.3em', 0.12)}
                    {spark('16%', '-1.2em', 0.08)}
                </>
            }
            iconFrame={(img) => (
                <span
                    style={{
                        display: 'block',
                        width: '4em',
                        height: '4em',
                        boxSizing: 'border-box',
                        padding: '0.32em',
                        borderRadius: '50%',
                        background: STONE_BLOCK,
                        boxShadow: `0 0 0.5em ${withAlpha(accent, 0.45)}`,
                    }}
                >
                    <span
                        style={{
                            display: 'block',
                            width: '100%',
                            height: '100%',
                            borderRadius: '50%',
                            overflow: 'hidden',
                            boxShadow: `0 0 0 0.07em ${accent}`,
                        }}
                    >
                        {img}
                    </span>
                </span>
            )}
            box={{
                border: '0.1em solid #5A514A',
                background: 'rgba(0,0,0,.4)',
                boxShadow: `inset 0 -0.15em 0.4em ${withAlpha(accent, 0.25)}`,
                clipPath: chamfer(0.25),
            }}
        />
    );
}
