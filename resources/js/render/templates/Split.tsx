import type { CSSProperties } from 'react';

import { Emblem } from './parts/Emblem';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, isVisible, rootStyle, withAlpha } from './styles';
import type { TemplateProps } from './types';

/**
 * Modular (CR-005, AC-004-25): three separate pieces — round icon; name / emblem + rank / LP;
 * W/L over the streak. Each piece keeps its border when the background is transparent.
 */
export function Split({ config, variables: v }: TemplateProps) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const { accent } = config.colors;

    const block: CSSProperties = {
        display: 'flex',
        borderRadius: '0.6em',
        background: 'var(--w-bg)',
        border: `0.07em solid ${withAlpha('#FFFFFF', 0.14)}`,
        boxShadow: config.transparentBackground ? 'none' : '0 0.3em 0.9em rgba(0,0,0,.35)',
        minWidth: 0,
    };
    const line = (): CSSProperties => ({ background: withAlpha('#FFFFFF', 0.12) });

    const top = show('riot_id') || show('level') || show('queue_label');
    const rankRow = show('emblem') || show('rank');
    const lp = show('lp') && v.tier !== null && v.lp !== null;
    const record = show('wins_losses') || show('winrate');
    const streak = show('streak') && v.streak !== 0 && v.streak_type !== null;

    return (
        <div
            data-template="split"
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div style={{ display: 'inline-flex', alignItems: 'stretch', gap: '0.45em', maxWidth: '100%' }}>
                {show('icon') && (
                    <span
                        style={{
                            flex: 'none',
                            alignSelf: 'center',
                            width: '4.2em',
                            height: '4.2em',
                            padding: '0.16em',
                            boxSizing: 'border-box',
                            borderRadius: '50%',
                            background: `conic-gradient(from 200deg, ${accent}, ${withAlpha(accent, 0.2)}, ${accent})`,
                            boxShadow: `0 0 0.7em ${withAlpha(accent, 0.45)}`,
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
                                    borderRadius: '50%',
                                    objectFit: 'cover',
                                }}
                            />
                        ) : (
                            <span
                                style={{
                                    display: 'block',
                                    width: '100%',
                                    height: '100%',
                                    borderRadius: '50%',
                                    background: 'rgba(127,127,127,.45)',
                                }}
                            />
                        )}
                    </span>
                )}

                {(top || rankRow || lp) && (
                    <div style={{ ...block, flexDirection: 'column' }}>
                        {top && (
                            <div
                                style={{
                                    display: 'flex',
                                    alignItems: 'baseline',
                                    gap: '0.5em',
                                    padding: '0.5em 0.9em 0.35em',
                                    minWidth: 0,
                                }}
                            >
                                {show('queue_label') && <QueueLabel v={v} />}
                                {show('riot_id') && <RiotId v={v} style={{ fontSize: '1.35em', maxWidth: '10em' }} />}
                                {show('level') && <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />}
                            </div>
                        )}
                        {(rankRow || lp) && (
                            <div
                                style={{
                                    display: 'flex',
                                    borderTop: top ? `0.07em solid ${withAlpha('#FFFFFF', 0.12)}` : 'none',
                                }}
                            >
                                {rankRow && (
                                    <div
                                        style={{
                                            display: 'flex',
                                            alignItems: 'center',
                                            gap: '0.4em',
                                            padding: '0.35em 0.9em',
                                            flex: 1,
                                            minWidth: 0,
                                        }}
                                    >
                                        {show('emblem') && (
                                            <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={1.5} />
                                        )}
                                        {show('rank') && (
                                            <RankLabel
                                                v={v}
                                                style={{ textTransform: 'uppercase', letterSpacing: '0.03em' }}
                                            />
                                        )}
                                    </div>
                                )}
                                {rankRow && lp && <span aria-hidden="true" style={{ ...line(), width: '0.07em' }} />}
                                {lp && (
                                    <div style={{ display: 'flex', alignItems: 'center', padding: '0.35em 0.9em' }}>
                                        <Lp v={v} />
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                )}

                {(record || streak) && (
                    <div style={{ ...block, flexDirection: 'column', justifyContent: 'center' }}>
                        {record && (
                            <div
                                style={{
                                    display: 'flex',
                                    gap: '0.4em',
                                    justifyContent: 'center',
                                    padding: '0.45em 0.8em',
                                    whiteSpace: 'nowrap',
                                }}
                            >
                                {show('wins_losses') && <WinLoss v={v} locale={locale} />}
                                {show('winrate') && <Winrate v={v} locale={locale} />}
                            </div>
                        )}
                        {record && streak && <span aria-hidden="true" style={{ ...line(), height: '0.07em' }} />}
                        {streak && (
                            <div style={{ display: 'flex', justifyContent: 'center', padding: '0.35em 0.8em' }}>
                                <Streak v={v} locale={locale} />
                            </div>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}
