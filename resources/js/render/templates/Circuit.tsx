import { QueueLabel } from './parts/Stats';
import { Deco, Shape, ThemedLayout, chamfer, chamferRing, mask } from './parts/Themed';
import { isVisible, withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Fixed material: dark gunmetal (CR-006). */
const METAL = 'linear-gradient(180deg, #3A3A44, #17171D)';
const CUT = 1;
const TAB = 'polygon(0.7em 0, calc(100% - 0.7em) 0, 100% 100%, 0 100%)';

/**
 * Circuito (CR-006, AC-004-26): double red frame with cut corners and heavy segments, a tab at the
 * bottom with the queue (instead of a brand), and a vent grille. The queue label lives in the tab.
 */
export function Circuit(props: TemplateProps) {
    const { config, variables: v } = props;
    const { accent } = config.colors;

    return (
        <ThemedLayout
            {...props}
            slug="circuit"
            queueInHeader={false}
            padding="1em 1.6em 1.2em 1.4em"
            margin="0.5em 0.5em 1.1em 0.5em"
            decor={
                <>
                    <Deco style={{ inset: 0, clipPath: chamfer(CUT), background: 'var(--w-bg)' }} />
                    <Shape style={{ inset: 0 }} clip={chamferRing(CUT, 0.12)} fill={accent} glow={accent} />
                    <Shape
                        style={{ inset: '0.38em' }}
                        clip={chamferRing(CUT * 0.7, 0.06)}
                        fill={withAlpha(accent, 0.55)}
                    />
                    {/* Heavy segments on the edges. */}
                    <Shape
                        style={{ left: '24%', width: '26%', top: '-0.18em', height: '0.36em' }}
                        clip="polygon(0.36em 0, 100% 0, calc(100% - 0.36em) 100%, 0 100%)"
                        fill={accent}
                        glow={accent}
                    />
                    <Shape
                        style={{ right: '8%', width: '18%', bottom: '-0.18em', height: '0.36em' }}
                        clip="polygon(0 0, calc(100% - 0.36em) 0, 100% 100%, 0.36em 100%)"
                        fill={accent}
                        glow={accent}
                    />
                    <Deco
                        style={{
                            right: '6%',
                            top: '0.12em',
                            width: '1.5em',
                            height: '0.28em',
                            background: `repeating-linear-gradient(110deg, ${accent} 0 0.18em, transparent 0.18em 0.42em)`,
                        }}
                    />
                    {/* Vent grille. */}
                    <Deco
                        style={{
                            left: 'calc(50% - 1.6em)',
                            bottom: '-0.75em',
                            width: '3.2em',
                            height: '0.6em',
                            background: `repeating-linear-gradient(90deg, #2B2B33 0 0.14em, #0B0B0E 0.14em 0.3em), ${METAL}`,
                            border: `0.06em solid ${withAlpha(accent, 0.45)}`,
                            borderRadius: '0.12em',
                        }}
                    />
                    {/* The tab is always there; it carries the queue when that field is on. */}
                    <span
                        style={{
                            position: 'absolute',
                            left: '1.8em',
                            bottom: '-0.85em',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '0.4em',
                            padding: '0.22em 1em',
                            background: METAL,
                            clipPath: TAB,
                            whiteSpace: 'nowrap',
                        }}
                    >
                        {isVisible(config, 'queue_label') && (
                            <QueueLabel v={v} style={{ opacity: 1, fontWeight: 700 }} />
                        )}
                        <span
                            aria-hidden="true"
                            style={{ color: accent, fontWeight: 700, fontSize: '0.75em', letterSpacing: '-0.08em' }}
                        >
                            {'///'}
                        </span>
                    </span>
                </>
            }
            iconFrame={(img) => (
                <span style={{ position: 'relative', display: 'block', width: '4em', height: '4em' }}>
                    {/* Partial arc around the icon. */}
                    <Deco
                        style={{
                            inset: '-0.3em',
                            borderRadius: '50%',
                            background: `conic-gradient(from 200deg, ${accent} 0 35%, transparent 35% 55%, ${accent} 55% 70%, transparent 70%)`,
                            filter: `drop-shadow(0 0 0.25em ${accent})`,
                            ...mask('radial-gradient(circle, transparent 0 66%, #000 67% 70%, transparent 71%)'),
                        }}
                    />
                    <span
                        style={{
                            position: 'relative',
                            display: 'block',
                            width: '100%',
                            height: '100%',
                            boxSizing: 'border-box',
                            padding: '0.22em',
                            borderRadius: '50%',
                            background: METAL,
                            boxShadow: `inset 0 0 0 0.06em ${withAlpha(accent, 0.7)}`,
                        }}
                    >
                        <span
                            style={{
                                display: 'block',
                                width: '100%',
                                height: '100%',
                                borderRadius: '50%',
                                overflow: 'hidden',
                            }}
                        >
                            {img}
                        </span>
                    </span>
                </span>
            )}
            box={{
                border: `0.08em solid ${accent}`,
                background: withAlpha(accent, 0.08),
                boxShadow: `0 0 0.4em ${withAlpha(accent, 0.35)}`,
            }}
        />
    );
}
