import { Emblem } from './parts/Emblem';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, isVisible, rootStyle, withAlpha } from './styles';
import type { TemplateProps } from './types';

/**
 * Cristal (CR-005, AC-004-25): glass card with a background → accent gradient (none when
 * transparent, the light border stays), rounded-square icon, the name, and one line with rank ·
 * LP · W/L; the streak in a small pill at the top right.
 */
export function Glass({ config, variables: v }: TemplateProps) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const { accent, win } = config.colors;
    const transparent = config.transparentBackground;

    const header = show('riot_id') || show('level') || show('emblem') || show('queue_label');
    const summary =
        show('rank') || (show('lp') && v.tier !== null && v.lp !== null) || show('wins_losses') || show('winrate');
    const divider = (
        <span
            aria-hidden="true"
            style={{ width: '0.06em', alignSelf: 'stretch', background: 'rgba(255,255,255,.25)' }}
        />
    );

    const pieces = [
        show('rank') ? (
            <RankLabel key="rank" v={v} style={{ textTransform: 'uppercase', letterSpacing: '0.03em' }} />
        ) : null,
        show('lp') && v.tier !== null && v.lp !== null ? <Lp key="lp" v={v} /> : null,
        show('wins_losses') || show('winrate') ? (
            <span
                key="record"
                style={{
                    display: 'inline-flex',
                    gap: '0.4em',
                    padding: '0.05em 0.6em',
                    borderRadius: '999px',
                    border: `0.07em solid ${withAlpha(win, 0.6)}`,
                    background: withAlpha(win, 0.12),
                    fontSize: '0.85em',
                    whiteSpace: 'nowrap',
                }}
            >
                {show('wins_losses') && <WinLoss v={v} locale={locale} />}
                {show('winrate') && <Winrate v={v} locale={locale} />}
            </span>
        ) : null,
    ].filter((p) => p !== null);

    return (
        <div
            data-template="glass"
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div
                style={{
                    position: 'relative',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '0.85em',
                    padding: '0.8em 1em',
                    borderRadius: '0.9em',
                    border: `0.07em solid ${withAlpha('#FFFFFF', transparent ? 0.35 : 0.18)}`,
                    background: transparent
                        ? 'none'
                        : `linear-gradient(120deg, var(--w-bg) 35%, ${withAlpha(accent, 0.45)}), linear-gradient(180deg, ${withAlpha('#FFFFFF', 0.08)}, transparent)`,
                    boxShadow: transparent
                        ? 'none'
                        : `inset 0 0.06em 0 ${withAlpha('#FFFFFF', 0.2)}, 0 0.5em 1.4em rgba(0,0,0,.35)`,
                    backdropFilter: 'blur(8px)',
                    maxWidth: '100%',
                }}
            >
                {show('icon') &&
                    (v.icon_url ? (
                        <img
                            src={v.icon_url}
                            alt=""
                            style={{
                                flex: 'none',
                                width: '3.3em',
                                height: '3.3em',
                                borderRadius: '0.7em',
                                objectFit: 'cover',
                                border: `0.1em solid ${withAlpha(accent, 0.9)}`,
                                boxShadow: `0 0 0.6em ${withAlpha(accent, 0.6)}`,
                                boxSizing: 'border-box',
                            }}
                        />
                    ) : (
                        <span
                            style={{
                                flex: 'none',
                                width: '3.3em',
                                height: '3.3em',
                                borderRadius: '0.7em',
                                background: 'rgba(127,127,127,.35)',
                            }}
                        />
                    ))}

                <div style={{ display: 'flex', flexDirection: 'column', gap: '0.3em', minWidth: 0 }}>
                    {header && (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '0.45em', minWidth: 0 }}>
                            {show('emblem') && (
                                <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={1.6} />
                            )}
                            {show('queue_label') && <QueueLabel v={v} />}
                            {show('riot_id') && <RiotId v={v} style={{ fontSize: '1.35em', maxWidth: '10em' }} />}
                            {show('level') && <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />}
                        </div>
                    )}
                    {summary && (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '0.6em', minWidth: 0 }}>
                            {pieces.flatMap((piece, i) =>
                                i === 0 ? [piece] : [<span key={`d${i}`}>{divider}</span>, piece],
                            )}
                        </div>
                    )}
                </div>

                {show('streak') && v.streak !== 0 && v.streak_type !== null && (
                    <span
                        style={{
                            alignSelf: 'flex-start',
                            padding: '0.15em 0.5em',
                            borderRadius: '0.4em',
                            background: withAlpha(v.streak_type === 'win' ? win : config.colors.loss, 0.18),
                            fontSize: '0.85em',
                        }}
                    >
                        <Streak v={v} locale={locale} />
                    </span>
                )}
            </div>
        </div>
    );
}
