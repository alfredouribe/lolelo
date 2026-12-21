import type { TemplateProps } from './types';

import { Emblem } from './parts/Emblem';
import { Lp, RankLabel, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, isVisible, rootStyle, surfaceStyle } from './styles';

/** Big emblem with LP underneath; the rest of the fields, if enabled, in a small line below. */
export function BadgeOnly({ config, variables: v }: TemplateProps) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const align = JUSTIFY[config.align];
    const extras = show('wins_losses') || show('winrate') || show('streak');

    return (
        <div data-template="badge-only" style={{ ...rootStyle(config), display: 'flex', justifyContent: align }}>
            <div
                style={{
                    ...surfaceStyle(config),
                    display: 'inline-flex',
                    flexDirection: 'column',
                    alignItems: align,
                    gap: '0.2em',
                    padding: '0.5em 0.8em',
                    borderRadius: '0.75em',
                }}
            >
                {show('emblem') && <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={5} />}
                {show('rank') && <RankLabel v={v} style={{ fontSize: '1.1em' }} />}
                {show('lp') && <Lp v={v} style={{ fontSize: '1.6em', letterSpacing: '0.02em' }} />}
                {!show('lp') && !show('rank') && v.tier === null && <RankLabel v={v} />}
                {extras && (
                    <div style={{ display: 'flex', gap: '0.6em', fontSize: '0.85em' }}>
                        {show('wins_losses') && <WinLoss v={v} locale={locale} />}
                        {show('winrate') && <Winrate v={v} locale={locale} />}
                        {show('streak') && <Streak v={v} locale={locale} />}
                    </div>
                )}
            </div>
        </div>
    );
}
