import type { CSSProperties } from 'react';

import { Emblem } from './parts/Emblem';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, isVisible, rootStyle, withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Corner cut of the frame, in em. */
const CUT = 0.9;
/** Frame line thickness, in em. */
const LINE = 0.12;

const HEXAGON = 'polygon(25% 3%, 75% 3%, 100% 50%, 75% 97%, 25% 97%, 0 50%)';

/**
 * Neón (CR-005, AC-004-25): cut-corner frame drawn with lines (so a transparent background keeps
 * it), gradient accent → loss with a glow, hexagonal icon, Riot ID and chips for rank, LP and W/L;
 * the streak on the right.
 */
export function Neon({ config, variables: v }: TemplateProps) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const { accent, loss } = config.colors;
    const glow = `0 0 0.35em ${withAlpha(accent, 0.8)}`;

    const line = (style: CSSProperties): CSSProperties => ({
        position: 'absolute',
        boxShadow: glow,
        ...style,
    });
    const diagonal = CUT * Math.SQRT2;

    const chip = (color: string): CSSProperties => ({
        display: 'inline-flex',
        alignItems: 'center',
        gap: '0.3em',
        padding: '0.12em 0.55em',
        border: `0.08em solid ${withAlpha(color, 0.85)}`,
        borderRadius: '0.25em',
        background: withAlpha(color, 0.12),
        whiteSpace: 'nowrap',
        fontSize: '0.8em',
    });

    const header = show('riot_id') || show('level') || show('queue_label');
    const chips = show('rank') || show('emblem') || show('lp') || show('wins_losses') || show('winrate');

    return (
        <div
            data-template="neon"
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div
                style={{
                    position: 'relative',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '0.8em',
                    padding: '0.7em 1.3em 0.7em 0.9em',
                    maxWidth: '100%',
                }}
            >
                {/* Panel fill (none when transparent) and the frame lines. */}
                <span
                    aria-hidden="true"
                    style={{
                        position: 'absolute',
                        inset: 0,
                        background: `linear-gradient(90deg, var(--w-bg), var(--w-bg)), linear-gradient(90deg, ${withAlpha(accent, 0.08)}, ${withAlpha(loss, 0.08)})`,
                        clipPath: `polygon(${CUT}em 0, 100% 0, 100% calc(100% - ${CUT}em), calc(100% - ${CUT}em) 100%, 0 100%, 0 ${CUT}em)`,
                    }}
                />
                <span
                    aria-hidden="true"
                    style={line({
                        top: 0,
                        left: `${CUT}em`,
                        right: 0,
                        height: `${LINE}em`,
                        background: `linear-gradient(90deg, ${accent}, ${loss})`,
                    })}
                />
                <span
                    aria-hidden="true"
                    style={line({
                        bottom: 0,
                        left: 0,
                        right: `${CUT}em`,
                        height: `${LINE}em`,
                        background: `linear-gradient(90deg, ${accent}, ${loss})`,
                    })}
                />
                <span
                    aria-hidden="true"
                    style={line({ left: 0, top: `${CUT}em`, bottom: 0, width: `${LINE}em`, background: accent })}
                />
                <span
                    aria-hidden="true"
                    style={line({ right: 0, top: 0, bottom: `${CUT}em`, width: `${LINE}em`, background: loss })}
                />
                <span
                    aria-hidden="true"
                    style={line({
                        left: 0,
                        top: `${CUT - LINE / 2}em`,
                        width: `${diagonal}em`,
                        height: `${LINE}em`,
                        background: accent,
                        transformOrigin: 'left center',
                        transform: 'rotate(-45deg)',
                    })}
                />
                <span
                    aria-hidden="true"
                    style={line({
                        right: 0,
                        bottom: `${CUT - LINE / 2}em`,
                        width: `${diagonal}em`,
                        height: `${LINE}em`,
                        background: loss,
                        transformOrigin: 'right center',
                        transform: 'rotate(-45deg)',
                    })}
                />
                {/* Dashes just inside the top-right edge. */}
                <span
                    aria-hidden="true"
                    style={{
                        position: 'absolute',
                        top: '0.35em',
                        right: '1.4em',
                        width: '3.5em',
                        height: '0.14em',
                        background: `repeating-linear-gradient(90deg, ${loss} 0 0.45em, transparent 0.45em 0.7em)`,
                        opacity: 0.85,
                    }}
                />

                {show('icon') && (
                    <span
                        style={{
                            position: 'relative',
                            flex: 'none',
                            width: '3.2em',
                            height: '3.2em',
                            padding: '0.14em',
                            boxSizing: 'border-box',
                            clipPath: HEXAGON,
                            background: `linear-gradient(135deg, ${accent}, ${loss})`,
                        }}
                    >
                        {v.icon_url ? (
                            <img
                                src={v.icon_url}
                                alt=""
                                style={{
                                    display: 'block',
                                    width: '100%',
                                    height: '100%',
                                    objectFit: 'cover',
                                    clipPath: HEXAGON,
                                }}
                            />
                        ) : (
                            <span
                                style={{
                                    display: 'block',
                                    width: '100%',
                                    height: '100%',
                                    clipPath: HEXAGON,
                                    background: 'rgba(127,127,127,.45)',
                                }}
                            />
                        )}
                    </span>
                )}

                <div
                    style={{
                        position: 'relative',
                        display: 'flex',
                        flexDirection: 'column',
                        gap: '0.35em',
                        minWidth: 0,
                    }}
                >
                    {header && (
                        <div style={{ display: 'flex', alignItems: 'baseline', gap: '0.5em', minWidth: 0 }}>
                            {show('queue_label') && <QueueLabel v={v} style={{ color: 'var(--w-accent)' }} />}
                            {show('riot_id') && (
                                <RiotId
                                    v={v}
                                    style={{
                                        fontSize: '1.35em',
                                        maxWidth: '11em',
                                        textShadow: `0 0 0.3em ${withAlpha(accent, 0.6)}`,
                                    }}
                                />
                            )}
                            {show('level') && <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />}
                        </div>
                    )}
                    {chips && (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '0.45em', flexWrap: 'wrap' }}>
                            {(show('rank') || show('emblem')) && (
                                <span style={{ ...chip(accent), textTransform: 'uppercase', letterSpacing: '0.04em' }}>
                                    {show('emblem') && (
                                        <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={1.4} />
                                    )}
                                    {show('rank') && <RankLabel v={v} style={{ color: 'var(--w-accent)' }} />}
                                </span>
                            )}
                            {show('lp') && v.tier !== null && v.lp !== null && (
                                <span style={chip(config.colors.text)}>
                                    <Lp v={v} />
                                </span>
                            )}
                            {(show('wins_losses') || show('winrate')) && (
                                <span style={chip(config.colors.text)}>
                                    {show('wins_losses') && <WinLoss v={v} locale={locale} />}
                                    {show('winrate') && <Winrate v={v} locale={locale} style={{ opacity: 0.85 }} />}
                                </span>
                            )}
                        </div>
                    )}
                </div>

                {show('streak') && (
                    <Streak
                        v={v}
                        locale={locale}
                        style={{ position: 'relative', fontSize: '1.3em', marginLeft: '0.3em' }}
                    />
                )}
            </div>
        </div>
    );
}
