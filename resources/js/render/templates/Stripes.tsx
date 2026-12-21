import type { CSSProperties } from 'react';

import { Deco, ThemedLayout } from './parts/Themed';
import { withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Horizontal slant of every piece, in em. */
const SLANT = 1.1;
const PARALLELOGRAM = `polygon(${SLANT}em 0, 100% 0, calc(100% - ${SLANT}em) 100%, 0 100%)`;

/**
 * Franjas (CR-006, AC-004-26): slanted panel with skewed bars above and below in the accent and a
 * second tone (the text color, faded), a slanted icon and a slanted W/L box. Broadcast look.
 */
export function Stripes(props: TemplateProps) {
    const { accent, text } = props.config.colors;
    const second = withAlpha(text, 0.75);

    const bar = (color: string, style: CSSProperties, skew = 40): CSSProperties => ({
        height: '0.42em',
        background: color,
        transform: `skewX(-${skew}deg)`,
        ...style,
    });

    return (
        <ThemedLayout
            {...props}
            slug="stripes"
            padding={`0.85em ${SLANT + 1}em 0.85em ${SLANT + 0.4}em`}
            margin="1em 0.8em 1em 1.6em"
            nameStyle={{ fontSize: '1.6em', letterSpacing: '0.04em', textTransform: 'uppercase' }}
            decor={
                <>
                    <Deco style={{ inset: 0, clipPath: PARALLELOGRAM, background: 'var(--w-bg)' }} />
                    {/* Edge lines of the panel. */}
                    <Deco
                        style={bar(withAlpha(second, 0.6), { left: `${SLANT}em`, right: 0, top: 0, height: '0.08em' })}
                    />
                    <Deco
                        style={bar(withAlpha(second, 0.6), {
                            left: 0,
                            right: `${SLANT}em`,
                            bottom: 0,
                            height: '0.08em',
                        })}
                    />
                    {/* Bars above. */}
                    <Deco style={bar(accent, { left: '6%', width: '22%', top: '-0.75em' })} />
                    <Deco style={bar(second, { left: '31%', width: '9%', top: '-0.75em' })} />
                    <Deco
                        style={bar(withAlpha(accent, 0.55), {
                            left: '62%',
                            width: '20%',
                            top: '-0.55em',
                            height: '0.22em',
                        })}
                    />
                    <Deco style={bar(second, { left: '85%', width: '7%', top: '-0.75em' })} />
                    {/* Bars below. */}
                    <Deco style={bar(second, { left: '3%', width: '12%', bottom: '-0.75em' })} />
                    <Deco style={bar(accent, { left: '38%', width: '30%', bottom: '-0.75em' })} />
                    <Deco
                        style={bar(withAlpha(second, 0.6), {
                            left: '72%',
                            width: '14%',
                            bottom: '-0.55em',
                            height: '0.22em',
                        })}
                    />
                    {/* Tall slashes at both ends. */}
                    <Deco
                        style={bar(
                            accent,
                            {
                                left: '-1.3em',
                                top: '-0.6em',
                                width: '0.55em',
                                height: 'calc(100% + 1.2em)',
                            },
                            22,
                        )}
                    />
                    <Deco style={bar(second, { left: '-0.45em', top: '15%', width: '0.22em', height: '70%' }, 22)} />
                    <Deco
                        style={bar(
                            second,
                            {
                                right: '-0.9em',
                                top: '-0.6em',
                                width: '0.3em',
                                height: 'calc(100% + 1.2em)',
                            },
                            22,
                        )}
                    />
                    <Deco
                        style={bar(
                            withAlpha(accent, 0.7),
                            {
                                right: '-0.25em',
                                top: '20%',
                                width: '0.18em',
                                height: '60%',
                            },
                            22,
                        )}
                    />
                </>
            }
            iconFrame={(img) => (
                <span
                    style={{
                        display: 'block',
                        width: '4.6em',
                        height: '3.9em',
                        boxSizing: 'border-box',
                        padding: '0.16em',
                        clipPath: PARALLELOGRAM,
                        background: `linear-gradient(135deg, ${accent}, ${second})`,
                    }}
                >
                    <span style={{ display: 'block', width: '100%', height: '100%', clipPath: PARALLELOGRAM }}>
                        {img}
                    </span>
                </span>
            )}
            box={{
                paddingLeft: `${SLANT * 0.6 + 0.6}em`,
                paddingRight: `${SLANT * 0.6 + 0.6}em`,
                background: `linear-gradient(90deg, ${withAlpha(accent, 0.16)}, ${withAlpha(second, 0.08)})`,
                borderTop: `0.1em solid ${accent}`,
                borderBottom: `0.1em solid ${second}`,
                clipPath: `polygon(${SLANT * 0.6}em 0, 100% 0, calc(100% - ${SLANT * 0.6}em) 100%, 0 100%)`,
            }}
        />
    );
}
