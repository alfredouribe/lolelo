import type { CSSProperties } from 'react';

import { Deco, Shape, ThemedLayout, chamfer, chamferRing, mask } from './parts/Themed';
import { withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Fixed material: brass (CR-006 — the accent only drives what glows). */
const BRASS = 'linear-gradient(180deg, #F6DC96 0%, #C9973F 38%, #7A5418 52%, #B8862F 70%, #E7C278 100%)';
const BRASS_EDGE = '#8A6420';
const CUT = 0.9;

/** A cog: solid hub + teeth (a conic pattern masked to a disc). */
function gear(size: number): CSSProperties {
    return {
        width: `${size}em`,
        height: `${size}em`,
        borderRadius: '50%',
        background: `radial-gradient(circle, #241805 0 18%, #E7C278 19% 26%, #9A6C22 27% 56%, transparent 57%), repeating-conic-gradient(#C9973F 0 11deg, transparent 11deg 22.5deg)`,
        ...mask('radial-gradient(circle, #000 0 69%, transparent 70%)'),
    };
}

function gem(size: number, accent: string): CSSProperties {
    return {
        width: `${size}em`,
        height: `${size}em`,
        transform: 'rotate(45deg)',
        background: `radial-gradient(circle at 35% 35%, #FFFFFF 0 12%, ${accent} 40%, ${withAlpha(accent, 0.55)} 100%)`,
        border: `0.08em solid ${BRASS_EDGE}`,
        boxShadow: `0 0 0.45em ${withAlpha(accent, 0.9)}`,
    };
}

/**
 * Engranajes (CR-006, AC-004-26): brass bevelled frame with rivets, two cogs peeking from the left,
 * a cog around the icon, gems and a crystal that glow with the accent.
 */
export function Clockwork(props: TemplateProps) {
    const { accent } = props.config.colors;
    const rivet = (left: string, top: string): CSSProperties => ({
        left,
        top,
        width: '0.32em',
        height: '0.32em',
        borderRadius: '50%',
        background: 'radial-gradient(circle at 35% 35%, #FFF1C4, #9A6C22 70%)',
    });

    return (
        <ThemedLayout
            {...props}
            slug="clockwork"
            padding="0.9em 1.4em 0.9em 1.3em"
            margin="1.2em 0.4em 0.5em 1.4em"
            nameStyle={{ textShadow: '0 0.06em 0.12em rgba(0,0,0,.8)' }}
            decor={
                <>
                    <Deco style={{ ...gear(2.9), left: '-1.5em', top: '-0.9em' }} />
                    <Deco style={{ ...gear(2.2), left: '-1.1em', bottom: '-0.6em' }} />
                    <Deco style={{ inset: 0, clipPath: chamfer(CUT), background: 'var(--w-bg)' }} />
                    <Deco style={{ inset: 0, clipPath: chamferRing(CUT, 0.32), background: BRASS }} />
                    <Deco
                        style={{
                            inset: '0.42em',
                            clipPath: chamferRing(CUT * 0.6, 0.06),
                            background: withAlpha(accent, 0.7),
                        }}
                    />
                    <Deco style={rivet('22%', '0.02em')} />
                    <Deco style={rivet('48%', '0.02em')} />
                    <Deco style={rivet('22%', 'calc(100% - 0.34em)')} />
                    <Deco style={rivet('74%', 'calc(100% - 0.34em)')} />
                    <Deco style={{ ...gem(0.62, accent), left: 'calc(62% - 0.31em)', top: '-0.22em' }} />
                    <Deco style={{ ...gem(0.62, accent), left: 'calc(88% - 0.31em)', bottom: '-0.22em' }} />
                    {/* Crystal over the top-right corner. */}
                    <Shape
                        style={{ right: '1.6em', top: '-1.25em', width: '0.95em', height: '1.7em' }}
                        clip="polygon(50% 0, 100% 32%, 78% 100%, 22% 100%, 0 32%)"
                        fill={`linear-gradient(160deg, #FFFFFF 0%, ${accent} 45%, ${withAlpha(accent, 0.6)} 100%)`}
                        glow={accent}
                    />
                </>
            }
            iconFrame={(img) => (
                <span style={{ position: 'relative', display: 'block', width: '4em', height: '4em' }}>
                    <Deco style={{ ...gear(4.9), left: '-0.45em', top: '-0.45em' }} />
                    <span
                        style={{
                            position: 'relative',
                            display: 'block',
                            width: '100%',
                            height: '100%',
                            boxSizing: 'border-box',
                            padding: '0.26em',
                            borderRadius: '50%',
                            background: BRASS,
                            boxShadow: `0 0 0.4em ${withAlpha(accent, 0.45)}`,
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
                </span>
            )}
            box={{
                border: `0.08em solid ${withAlpha('#C9973F', 0.75)}`,
                background: 'rgba(0,0,0,.35)',
                clipPath: chamfer(0.35),
            }}
        />
    );
}
