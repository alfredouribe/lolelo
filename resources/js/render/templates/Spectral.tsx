import type { CSSProperties } from 'react';

import { Deco, Shape, ThemedLayout } from './parts/Themed';
import { withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Fixed material: black iron and a dark silhouette (CR-006). */
const IRON = '#3C4A4F';
const NIGHT = 'linear-gradient(180deg, #13262B, #050B0D)';
const TOWERS =
    'polygon(0 100%, 0 62%, 8% 62%, 8% 48%, 14% 30%, 20% 48%, 20% 58%, 30% 58%, 30% 36%, 34% 36%, 40% 6%, 46% 36%, 50% 36%, 50% 52%, 60% 52%, 60% 30%, 66% 14%, 72% 30%, 72% 56%, 82% 56%, 82% 42%, 88% 26%, 94% 42%, 94% 70%, 100% 70%, 100% 100%)';

/**
 * Espectral (CR-006, AC-004-26): teal mist and ghost flames around a dark panel, a chain hanging
 * from the left and towers against the light on the right. Everything static (OBS CPU).
 */
export function Spectral(props: TemplateProps) {
    const { accent } = props.config.colors;

    const mist = (style: CSSProperties) => (
        <Deco
            style={{
                borderRadius: '50%',
                background: `radial-gradient(ellipse, ${withAlpha(accent, 0.4)}, transparent 70%)`,
                filter: 'blur(0.25em)',
                ...style,
            }}
        />
    );
    const flame = (style: CSSProperties) => (
        <Deco
            style={{
                width: '1em',
                height: '2em',
                borderRadius: '50% 50% 50% 50% / 70% 70% 30% 30%',
                background: `linear-gradient(0deg, ${withAlpha(accent, 0.85)}, ${withAlpha(accent, 0.3)} 60%, transparent)`,
                filter: `blur(0.05em) drop-shadow(0 0 0.25em ${accent})`,
                ...style,
            }}
        />
    );
    const link = (k: number) => (
        <Deco
            key={k}
            style={{
                left: `${-0.6 - k * 0.62}em`,
                bottom: `${-0.35 - k * 0.3}em`,
                width: '0.85em',
                height: '0.5em',
                borderRadius: '50%',
                border: `0.13em solid ${IRON}`,
                boxShadow: `0 0 0.2em ${withAlpha(accent, 0.35)}`,
                transform: `rotate(${k % 2 === 0 ? 25 : 70}deg)`,
            }}
        />
    );

    return (
        <ThemedLayout
            {...props}
            slug="spectral"
            padding="0.9em 1.5em 0.9em 1.3em"
            margin="1.8em 3.2em 1.2em 3.4em"
            nameStyle={{ textShadow: `0 0 0.4em ${withAlpha(accent, 0.7)}` }}
            decor={
                <>
                    {/* Towers against the light, behind the panel. */}
                    <Shape
                        style={{ right: '-3em', top: '-1.7em', width: '6em', height: '4.4em' }}
                        clip={TOWERS}
                        fill={NIGHT}
                        glow={withAlpha(accent, 0.6)}
                    />
                    <Deco
                        style={{
                            inset: 0,
                            borderRadius: '0.6em',
                            background: 'var(--w-bg)',
                            border: `0.08em solid ${withAlpha(accent, 0.55)}`,
                            boxShadow: `0 0 0.7em ${withAlpha(accent, 0.45)}, inset 0 0 1em ${withAlpha(accent, 0.18)}`,
                        }}
                    />
                    {mist({ left: '-3.2em', top: '-0.6em', width: '3.8em', height: '3.4em' })}
                    {mist({ left: '20%', top: '-1.3em', width: '40%', height: '1.6em' })}
                    {mist({ left: '10%', bottom: '-1.25em', width: '60%', height: '1.6em' })}
                    {mist({ right: '-2.4em', bottom: '-0.9em', width: '3em', height: '2em' })}
                    {flame({ left: '-1.2em', top: '-1.3em', transform: 'rotate(-20deg)' })}
                    {flame({ left: '-0.3em', top: '-1.7em', height: '2.4em', transform: 'rotate(-6deg)' })}
                    {flame({ left: '12%', top: '-1.2em', width: '0.8em', height: '1.6em', transform: 'rotate(10deg)' })}
                    {flame({
                        left: '-1.6em',
                        bottom: '-0.2em',
                        width: '0.9em',
                        height: '1.8em',
                        transform: 'rotate(-50deg)',
                    })}
                    {[0, 1, 2, 3, 4].map(link)}
                </>
            }
            iconFrame={(img) => (
                <span
                    style={{
                        display: 'block',
                        width: '4em',
                        height: '4em',
                        boxSizing: 'border-box',
                        padding: '0.18em',
                        borderRadius: '50%',
                        background: `linear-gradient(160deg, ${accent}, ${IRON} 60%)`,
                        boxShadow: `0 0 0.7em ${withAlpha(accent, 0.75)}`,
                    }}
                >
                    <span
                        style={{
                            display: 'block',
                            width: '100%',
                            height: '100%',
                            borderRadius: '50%',
                            overflow: 'hidden',
                        }}
                    >
                        {img}
                    </span>
                </span>
            )}
            box={{
                borderRadius: '0.4em',
                border: `0.08em solid ${withAlpha(accent, 0.45)}`,
                background: 'rgba(0,0,0,.35)',
            }}
        />
    );
}
