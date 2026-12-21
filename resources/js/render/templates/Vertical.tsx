import type { ReactNode } from 'react';

import type { WidgetField } from '@/types/generated';

import { Emblem } from './parts/Emblem';
import { ProfileIcon } from './parts/ProfileIcon';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, orderedFields, rootStyle, surfaceStyle } from './styles';
import type { TemplateProps } from './types';

const FIELDS: readonly WidgetField[] = [
    'queue_label',
    'icon',
    'riot_id',
    'level',
    'emblem',
    'rank',
    'lp',
    'wins_losses',
    'winrate',
    'streak',
];

/** Narrow column for a side of the scene, fields stacked in the user's order. */
export function Vertical({ config, variables: v }: TemplateProps) {
    const locale = config.locale;
    const align = JUSTIFY[config.align];

    const node = (field: WidgetField): ReactNode => {
        switch (field) {
            case 'queue_label':
                return <QueueLabel v={v} />;
            case 'icon':
                return <ProfileIcon url={v.icon_url} size={2.8} />;
            case 'riot_id':
                return <RiotId v={v} style={{ maxWidth: '100%' }} />;
            case 'level':
                return <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />;
            case 'emblem':
                return <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={4.2} />;
            case 'rank':
                return <RankLabel v={v} style={{ fontSize: '1.1em', maxWidth: '100%' }} />;
            case 'lp':
                return <Lp v={v} style={{ fontSize: '1.2em' }} />;
            case 'wins_losses':
                return <WinLoss v={v} locale={locale} />;
            case 'winrate':
                return <Winrate v={v} locale={locale} />;
            case 'streak':
                return <Streak v={v} locale={locale} />;
        }
    };

    return (
        <div data-template="vertical" style={{ ...rootStyle(config), display: 'flex', justifyContent: align }}>
            <div
                style={{
                    ...surfaceStyle(config),
                    width: '9.5em',
                    display: 'flex',
                    flexDirection: 'column',
                    alignItems: align,
                    gap: '0.35em',
                    padding: '0.8em 0.6em',
                    borderRadius: '0.75em',
                    borderTop: config.transparentBackground ? undefined : '0.2em solid var(--w-accent)',
                }}
            >
                {orderedFields(config, FIELDS).map((field) => (
                    <div key={field} style={{ display: 'flex', justifyContent: align, maxWidth: '100%', minWidth: 0 }}>
                        {node(field)}
                    </div>
                ))}
            </div>
        </div>
    );
}
