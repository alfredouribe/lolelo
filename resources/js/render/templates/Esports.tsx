import type { CSSProperties } from 'react';

import { Emblem } from './parts/Emblem';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, isVisible, rootStyle, withAlpha } from './styles';
import type { TemplateProps } from './types';

const SHIELD = 'polygon(50% 0, 100% 12%, 100% 58%, 50% 100%, 0 58%, 0 12%)';

/** A ring (border only) of any background, so a transparent widget keeps its frame. */
function ring(background: string, width: string, radius: string): CSSProperties {
    return {
        position: 'absolute',
        inset: 0,
        padding: width,
        borderRadius: radius,
        background,
        WebkitMask: 'linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0)',
        WebkitMaskComposite: 'xor',
        mask: 'linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0)',
    } as CSSProperties;
}

/**
 * Esports (CR-005, AC-004-25): metallic bar with an accent-tinted bevel ring and highlight lines,
 * a shield for the icon, the name in capitals, a rank + LP chip and a W/L chip; the streak after a
 * divider on the right.
 */
export function Esports({ config, variables: v }: TemplateProps) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const { accent, win, loss } = config.colors;
    const metal = `linear-gradient(135deg, #9CA3AF, #F3F4F6 22%, #6B7280 45%, ${accent} 70%, #4B5563)`;

    const header = show('riot_id') || show('level') || show('queue_label');
    const rankChip = show('rank') || show('emblem') || (show('lp') && v.tier !== null && v.lp !== null);
    const record = show('wins_losses') || show('winrate');
    const streak = show('streak') && v.streak !== 0 && v.streak_type !== null;

    return (
        <div
            data-template="esports"
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div
                style={{
                    position: 'relative',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '0.85em',
                    padding: '0.65em 1.1em 0.65em 0.75em',
                    borderRadius: '0.45em',
                    background: `linear-gradient(180deg, ${withAlpha('#FFFFFF', 0.06)}, transparent 45%), var(--w-bg)`,
                    boxShadow: config.transparentBackground ? 'none' : '0 0.3em 1em rgba(0,0,0,.45)',
                    maxWidth: '100%',
                }}
            >
                <span aria-hidden="true" style={ring(metal, '0.14em', '0.45em')} />
                <span
                    aria-hidden="true"
                    style={{
                        position: 'absolute',
                        top: 0,
                        left: '12%',
                        right: '12%',
                        height: '0.12em',
                        background: `linear-gradient(90deg, transparent, ${accent}, transparent)`,
                        boxShadow: `0 0 0.4em ${withAlpha(accent, 0.7)}`,
                    }}
                />
                <span
                    aria-hidden="true"
                    style={{
                        position: 'absolute',
                        bottom: 0,
                        left: '20%',
                        right: '20%',
                        height: '0.1em',
                        background: `linear-gradient(90deg, transparent, ${accent}, transparent)`,
                    }}
                />

                {show('icon') && (
                    <span
                        style={{
                            position: 'relative',
                            flex: 'none',
                            width: '3.1em',
                            height: '3.5em',
                            padding: '0.16em',
                            boxSizing: 'border-box',
                            clipPath: SHIELD,
                            background: `linear-gradient(160deg, ${accent}, #4B5563 55%, ${accent})`,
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
                                    clipPath: SHIELD,
                                }}
                            />
                        ) : (
                            <span
                                style={{
                                    display: 'block',
                                    width: '100%',
                                    height: '100%',
                                    clipPath: SHIELD,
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
                            {show('queue_label') && <QueueLabel v={v} />}
                            {show('riot_id') && (
                                <RiotId
                                    v={v}
                                    style={{
                                        fontSize: '1.4em',
                                        fontWeight: 800,
                                        textTransform: 'uppercase',
                                        letterSpacing: '0.04em',
                                        maxWidth: '10em',
                                        textShadow: '0 0.06em 0 rgba(0,0,0,.6)',
                                    }}
                                />
                            )}
                            {show('level') && <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />}
                        </div>
                    )}
                    {(rankChip || record) && (
                        <div
                            style={{
                                display: 'flex',
                                alignItems: 'center',
                                gap: '0.5em',
                                flexWrap: 'wrap',
                                fontSize: '0.85em',
                            }}
                        >
                            {rankChip && (
                                <span
                                    style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        borderRadius: '0.3em',
                                        overflow: 'hidden',
                                        border: `0.07em solid ${withAlpha(accent, 0.7)}`,
                                        whiteSpace: 'nowrap',
                                    }}
                                >
                                    {(show('emblem') || show('rank')) && (
                                        <span
                                            style={{
                                                display: 'inline-flex',
                                                alignItems: 'center',
                                                gap: '0.3em',
                                                padding: '0.1em 0.6em 0.1em 0.3em',
                                                background: `linear-gradient(90deg, ${withAlpha(accent, 0.45)}, ${withAlpha(accent, 0.15)})`,
                                                textTransform: 'uppercase',
                                                letterSpacing: '0.04em',
                                            }}
                                        >
                                            {show('emblem') && (
                                                <Emblem
                                                    tier={v.tier}
                                                    url={v.emblem_url}
                                                    label={v.rank_label}
                                                    size={1.5}
                                                />
                                            )}
                                            {show('rank') && <RankLabel v={v} style={{ color: 'var(--w-text)' }} />}
                                        </span>
                                    )}
                                    {show('lp') && v.tier !== null && v.lp !== null && (
                                        <span style={{ padding: '0.1em 0.6em', background: 'rgba(0,0,0,.35)' }}>
                                            <Lp v={v} />
                                        </span>
                                    )}
                                </span>
                            )}
                            {record && (
                                <span
                                    style={{
                                        display: 'inline-flex',
                                        gap: '0.4em',
                                        padding: '0.1em 0.65em',
                                        borderRadius: '999px',
                                        border: `0.07em solid ${withAlpha(win, 0.55)}`,
                                        background: `linear-gradient(90deg, ${withAlpha(win, 0.15)}, ${withAlpha(loss, 0.15)})`,
                                        whiteSpace: 'nowrap',
                                    }}
                                >
                                    {show('wins_losses') && <WinLoss v={v} locale={locale} />}
                                    {show('winrate') && <Winrate v={v} locale={locale} />}
                                </span>
                            )}
                        </div>
                    )}
                </div>

                {streak && (
                    <>
                        <span
                            aria-hidden="true"
                            style={{
                                position: 'relative',
                                alignSelf: 'stretch',
                                width: '0.07em',
                                background: withAlpha(accent, 0.45),
                            }}
                        />
                        <Streak v={v} locale={locale} style={{ position: 'relative', fontSize: '1.3em' }} />
                    </>
                )}
            </div>
        </div>
    );
}
