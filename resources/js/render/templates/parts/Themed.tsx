import type { CSSProperties, ReactNode } from 'react';

import type { TemplateSlug } from '@/types/generated';

import { JUSTIFY, isVisible, rootStyle } from '../styles';
import type { TemplateProps } from '../types';
import { Emblem } from './Emblem';
import { Level, Lp, QueueLabel, RankLabel, RiotId, Streak, WinLoss, Winrate } from './Stats';

/** Octagon with 45° corner cuts of `c` em. */
export function chamfer(c: number): string {
    return `polygon(${c}em 0, calc(100% - ${c}em) 0, 100% ${c}em, 100% calc(100% - ${c}em), calc(100% - ${c}em) 100%, ${c}em 100%, 0 calc(100% - ${c}em), 0 ${c}em)`;
}

/**
 * A chamfered ring `t` em thick (the hole is the same octagon inset by `t`). Drawn with an even-odd
 * polygon so a transparent background still shows the frame and nothing behind the content.
 */
export function chamferRing(c: number, t: number): string {
    const outer = [
        `${c}em 0`,
        `calc(100% - ${c}em) 0`,
        `100% ${c}em`,
        `100% calc(100% - ${c}em)`,
        `calc(100% - ${c}em) 100%`,
        `${c}em 100%`,
        `0 calc(100% - ${c}em)`,
        `0 ${c}em`,
        `${c}em 0`,
    ];
    const i = c + t * 0.41;
    const inner = [
        `${i}em ${t}em`,
        `${t}em ${i}em`,
        `${t}em calc(100% - ${i}em)`,
        `${i}em calc(100% - ${t}em)`,
        `calc(100% - ${i}em) calc(100% - ${t}em)`,
        `calc(100% - ${t}em) calc(100% - ${i}em)`,
        `calc(100% - ${t}em) ${i}em`,
        `calc(100% - ${i}em) ${t}em`,
        `${i}em ${t}em`,
    ];
    return `polygon(evenodd, ${[...outer, ...inner].join(', ')})`;
}

/** Absolutely positioned decoration, hidden from assistive tech. */
export function Deco({ style }: { style: CSSProperties }) {
    return <span aria-hidden="true" style={{ position: 'absolute', display: 'block', ...style }} />;
}

/**
 * A clipped shape that can glow: the glow (drop-shadow) sits on a wrapper because clip-path would
 * cut it off if both were on the same element.
 */
export function Shape({
    style,
    clip,
    fill,
    glow,
}: {
    style: CSSProperties;
    clip: string;
    fill: string;
    glow?: string;
}) {
    return (
        <span
            aria-hidden="true"
            style={{
                position: 'absolute',
                display: 'block',
                filter: glow ? `drop-shadow(0 0 0.3em ${glow})` : undefined,
                ...style,
            }}
        >
            <span style={{ position: 'absolute', inset: 0, clipPath: clip, background: fill }} />
        </span>
    );
}

/** Same mask in both syntaxes: OBS's CEF still needs the -webkit- one. */
export function mask(value: string): CSSProperties {
    return { mask: value, WebkitMask: value } as CSSProperties;
}

type Props = TemplateProps & {
    slug: TemplateSlug;
    /** Frame and ornaments, drawn behind the content. */
    decor: ReactNode;
    /** Wraps the profile icon (an <img> or a grey disc that fills its box). */
    iconFrame: (img: ReactNode) => ReactNode;
    /** Style of the W/L + streak box. */
    box: CSSProperties;
    /** Inner padding of the panel; ornaments live around it. */
    padding: string;
    /** Room kept outside the panel for ornaments that stick out. */
    margin: string;
    nameStyle?: CSSProperties;
    /** False when the theme places the queue label itself (Circuit's tab). */
    queueInHeader?: boolean;
};

/**
 * Layout shared by the CR-006 themes, as in the reference sheet: icon in a ring, a column with
 * Riot ID / rank / LP, the big emblem, and a box with W/L and the streak. Each theme only brings
 * its frame (AC-004-26).
 */
export function ThemedLayout({
    config,
    variables: v,
    slug,
    decor,
    iconFrame,
    box,
    padding,
    margin,
    nameStyle,
    queueInHeader = true,
}: Props) {
    const show = (f: Parameters<typeof isVisible>[1]) => isVisible(config, f);
    const locale = config.locale;
    const streak = show('streak') && v.streak !== 0 && v.streak_type !== null;
    const hasBox = show('wins_losses') || show('winrate') || streak;
    const header = show('riot_id') || show('level') || (queueInHeader && show('queue_label'));
    const column = header || show('rank') || (show('lp') && v.tier !== null && v.lp !== null);

    const img = v.icon_url ? (
        <img
            src={v.icon_url}
            alt=""
            style={{ display: 'block', width: '100%', height: '100%', objectFit: 'cover', borderRadius: 'inherit' }}
        />
    ) : (
        <span
            style={{
                display: 'block',
                width: '100%',
                height: '100%',
                borderRadius: 'inherit',
                background: 'rgba(127,127,127,.45)',
            }}
        />
    );

    return (
        <div
            data-template={slug}
            style={{ ...rootStyle(config), display: 'flex', justifyContent: JUSTIFY[config.align] }}
        >
            <div
                style={{
                    position: 'relative',
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '1em',
                    padding,
                    margin,
                    maxWidth: '100%',
                    boxSizing: 'border-box',
                }}
            >
                {decor}

                {show('icon') && <span style={{ position: 'relative', flex: 'none' }}>{iconFrame(img)}</span>}

                {column && (
                    <div
                        style={{
                            position: 'relative',
                            display: 'flex',
                            flexDirection: 'column',
                            gap: '0.12em',
                            minWidth: 0,
                            textAlign: 'left',
                        }}
                    >
                        {header && (
                            <div style={{ display: 'flex', alignItems: 'baseline', gap: '0.5em', minWidth: 0 }}>
                                {queueInHeader && show('queue_label') && <QueueLabel v={v} />}
                                {show('riot_id') && (
                                    <RiotId v={v} style={{ fontSize: '1.25em', maxWidth: '11em', ...nameStyle }} />
                                )}
                                {show('level') && <Level v={v} locale={locale} style={{ fontSize: '0.8em' }} />}
                            </div>
                        )}
                        {show('rank') && <RankLabel v={v} style={{ fontSize: '1.1em' }} />}
                        {show('lp') && <Lp v={v} style={{ fontSize: '1.55em', lineHeight: 1.1 }} />}
                    </div>
                )}

                {show('emblem') && (
                    <span style={{ position: 'relative', flex: 'none' }}>
                        <Emblem tier={v.tier} url={v.emblem_url} label={v.rank_label} size={3.4} />
                    </span>
                )}

                {hasBox && (
                    <div
                        style={{
                            position: 'relative',
                            display: 'flex',
                            flexDirection: 'column',
                            alignItems: 'flex-start',
                            gap: '0.3em',
                            padding: '0.5em 0.9em',
                            flex: 'none',
                            ...box,
                        }}
                    >
                        {(show('wins_losses') || show('winrate')) && (
                            <div style={{ display: 'flex', gap: '0.5em', alignItems: 'baseline' }}>
                                {show('wins_losses') && <WinLoss v={v} locale={locale} />}
                                {show('winrate') && <Winrate v={v} locale={locale} style={{ opacity: 0.85 }} />}
                            </div>
                        )}
                        {streak && <Streak v={v} locale={locale} style={{ fontSize: '1.1em' }} />}
                    </div>
                )}
            </div>
        </div>
    );
}
