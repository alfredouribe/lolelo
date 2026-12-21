import type { TemplateProps } from './types';

import { formatWinrate } from './labels';
import { Emblem } from './parts/Emblem';
import { ProfileIcon } from './parts/ProfileIcon';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss } from './parts/Stats';
import { JUSTIFY, isVisible, rootStyle, surfaceStyle, withAlpha } from './styles';

/** Card: player header, emblem + rank, winrate bar and streak. Fixed layout, fields toggle on/off. */
export function Card({ config, variables: v }: TemplateProps) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const header = show('icon') || show('riot_id') || show('level');
    const rank = show('emblem') || show('rank') || show('lp') || show('queue_label');
    const record =
        show('wins_losses') || show('winrate') || (show('streak') && v.streak !== 0 && v.streak_type !== null);

    return (
        <div
            data-template="card"
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div
                style={{
                    ...surfaceStyle(config),
                    width: '18em',
                    padding: '0.9em 1em',
                    borderRadius: '0.75em',
                    border: config.transparentBackground
                        ? 'none'
                        : `1px solid ${withAlpha(config.colors.accent, 0.45)}`,
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '0.7em',
                }}
            >
                {header && (
                    <div style={{ display: 'flex', alignItems: 'center', gap: '0.6em', minWidth: 0 }}>
                        {show('icon') && <ProfileIcon url={v.icon_url} size={2.6} />}
                        <div style={{ display: 'flex', flexDirection: 'column', minWidth: 0, flex: 1 }}>
                            {show('riot_id') && <RiotId v={v} style={{ fontSize: '1.05em' }} />}
                            {show('level') && <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />}
                        </div>
                    </div>
                )}

                {rank && (
                    <div style={{ display: 'flex', alignItems: 'center', gap: '0.7em', minWidth: 0 }}>
                        {show('emblem') && <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={3.4} />}
                        <div style={{ display: 'flex', flexDirection: 'column', gap: '0.15em', minWidth: 0 }}>
                            {show('queue_label') && <QueueLabel v={v} />}
                            {show('rank') && <RankLabel v={v} style={{ fontSize: '1.2em' }} />}
                            {show('lp') && <Lp v={v} />}
                        </div>
                    </div>
                )}

                {record && (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '0.35em' }}>
                        {show('winrate') && v.winrate !== null && (
                            <div
                                data-part="winrate"
                                style={{ display: 'flex', alignItems: 'center', gap: '0.5em', fontSize: '0.85em' }}
                            >
                                <span
                                    aria-hidden="true"
                                    style={{
                                        flex: 1,
                                        height: '0.4em',
                                        borderRadius: '999px',
                                        background: withAlpha(config.colors.loss, 0.55),
                                        overflow: 'hidden',
                                    }}
                                >
                                    <span
                                        style={{
                                            display: 'block',
                                            height: '100%',
                                            width: `${Math.min(100, Math.max(0, v.winrate))}%`,
                                            background: 'var(--w-win)',
                                        }}
                                    />
                                </span>
                                <span style={{ fontWeight: 700 }}>{formatWinrate(v.winrate)}</span>
                            </div>
                        )}
                        <div
                            style={{
                                display: 'flex',
                                justifyContent: 'space-between',
                                gap: '0.5em',
                                fontSize: '0.85em',
                            }}
                        >
                            {show('wins_losses') ? <WinLoss v={v} locale={locale} /> : <span />}
                            {show('streak') && <Streak v={v} locale={locale} long />}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
