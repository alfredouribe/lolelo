import type { ReactNode } from 'react';

import type { WidgetField } from '@/types/generated';

import { Emblem } from './parts/Emblem';
import { ProfileIcon } from './parts/ProfileIcon';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './parts/Stats';
import { JUSTIFY, orderedFields, rootStyle, surfaceStyle } from './styles';
import type { TemplateProps } from './types';

const FIELDS: readonly WidgetField[] = [
    'icon',
    'emblem',
    'riot_id',
    'level',
    'rank',
    'lp',
    'wins_losses',
    'winrate',
    'streak',
    'queue_label',
];

/** One horizontal pill, fields in the user's order with thin separators. For the bottom of a scene. */
export function CompactLine({ config, variables: v }: TemplateProps) {
    const locale = config.locale;
    const items: ReactNode[] = [];

    for (const field of orderedFields(config, FIELDS)) {
        const node = renderField(field);
        if (node !== null) items.push(node);
    }

    function renderField(field: WidgetField): ReactNode {
        switch (field) {
            case 'icon':
                return <ProfileIcon key={field} url={v.icon_url} size={1.6} />;
            case 'emblem':
                return <Emblem key={field} tier={v.tier} url={v.emblem_url} label={v.rank_label} size={1.9} />;
            case 'riot_id':
                return <RiotId key={field} v={v} style={{ maxWidth: '12em' }} />;
            case 'level':
                return v.level === null ? null : <Level key={field} v={v} locale={locale} />;
            case 'rank':
                return <RankLabel key={field} v={v} />;
            case 'lp':
                return v.tier === null || v.lp === null ? null : <Lp key={field} v={v} />;
            case 'wins_losses':
                return <WinLoss key={field} v={v} locale={locale} />;
            case 'winrate':
                return v.winrate === null ? null : <Winrate key={field} v={v} locale={locale} />;
            case 'streak':
                return v.streak === 0 || v.streak_type === null ? null : <Streak key={field} v={v} locale={locale} />;
            case 'queue_label':
                return <QueueLabel key={field} v={v} />;
        }
    }

    return (
        <div
            data-template="compact-line"
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div
                style={{
                    ...surfaceStyle(config),
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '0.55em',
                    padding: '0.35em 0.8em',
                    borderRadius: '999px',
                    maxWidth: '100%',
                }}
            >
                {items.flatMap((node, i) =>
                    i === 0
                        ? [node]
                        : [
                              <span key={`sep-${i}`} aria-hidden="true" style={{ opacity: 0.35 }}>
                                  ·
                              </span>,
                              node,
                          ],
                )}
            </div>
        </div>
    );
}
