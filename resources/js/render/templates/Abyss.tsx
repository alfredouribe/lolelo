import { Deco, Shape, ThemedLayout, chamfer, mask } from './parts/Themed';
import { withAlpha } from './styles';
import type { TemplateProps } from './types';

/** Fixed material: dark violet stone behind the glowing thorns (CR-006). */
const DARK = '#1B1030';
/** Fixed, irregular thorn heights (em) so every render draws the same frame. */
const THORNS = [0.95, 0.45, 0.75, 0.3, 0.9, 0.5, 0.65, 0.35, 0.85, 0.55, 0.4, 0.8, 0.6];

/**
 * A ring of thorns `d` em deep around a rectangular hole. Tips point outwards; the hole edge sits
 * `t` em inside the valleys. Even-odd, so the middle stays empty.
 */
function thornRing(d: number, t: number, shift: number): string {
    const h = (k: number) => (THORNS[(k + shift) % THORNS.length] ?? 0.5) * d;
    const along = (f: number) => `calc(${d}em + (100% - ${2 * d}em) * ${f.toFixed(3)})`;
    const pts: string[] = [];
    const n = 12;
    const m = 2;

    for (let k = 0; k < n; k++) {
        pts.push(`${along(k / n)} ${d}em`, `${along((k + 0.5) / n)} ${(d - h(k)).toFixed(2)}em`);
    }
    for (let k = 0; k < m; k++) {
        pts.push(
            `calc(100% - ${d}em) ${along(k / m)}`,
            `calc(100% - ${(d - h(k + 3)).toFixed(2)}em) ${along((k + 0.5) / m)}`,
        );
    }
    for (let k = 0; k < n; k++) {
        pts.push(
            `${along(1 - k / n)} calc(100% - ${d}em)`,
            `${along(1 - (k + 0.5) / n)} calc(100% - ${(d - h(k + 5)).toFixed(2)}em)`,
        );
    }
    for (let k = 0; k < m; k++) {
        pts.push(`${d}em ${along(1 - k / m)}`, `${(d - h(k + 7)).toFixed(2)}em ${along(1 - (k + 0.5) / m)}`);
    }
    pts.push(`${d}em ${d}em`);

    const i = d + t;
    const hole = [
        `${i}em ${i}em`,
        `${i}em calc(100% - ${i}em)`,
        `calc(100% - ${i}em) calc(100% - ${i}em)`,
        `calc(100% - ${i}em) ${i}em`,
        `${i}em ${i}em`,
    ];

    return `polygon(evenodd, ${[...pts, ...hole].join(', ')})`;
}

const THORN = 'polygon(100% 0, 100% 100%, 0 50%)';

/**
 * Abismo (CR-006, AC-004-26): two layers of thorns (dark and accent) around the panel, long thorns
 * out of both ends and a vortex in the top-right corner.
 */
export function Abyss(props: TemplateProps) {
    const { accent } = props.config.colors;
    const bright = `linear-gradient(180deg, ${withAlpha('#FFFFFF', 0.35)}, transparent 45%), linear-gradient(90deg, ${accent}, ${withAlpha(accent, 0.75)})`;

    return (
        <ThemedLayout
            {...props}
            slug="abyss"
            padding="0.9em 1.5em"
            margin="1.3em 1.9em 1em 2.1em"
            nameStyle={{ textShadow: `0 0 0.35em ${withAlpha(accent, 0.6)}` }}
            decor={
                <>
                    <Deco style={{ inset: 0, clipPath: chamfer(0.5), background: 'var(--w-bg)' }} />
                    <Shape
                        style={{ inset: '-0.85em' }}
                        clip={thornRing(1.15, 0.3, 4)}
                        fill={DARK}
                        glow={withAlpha(accent, 0.7)}
                    />
                    <Shape style={{ inset: '-0.5em' }} clip={thornRing(0.8, 0.12, 0)} fill={bright} glow={accent} />
                    <Shape
                        style={{
                            left: '-2.1em',
                            top: 'calc(50% - 0.7em)',
                            width: '2.4em',
                            height: '0.55em',
                            transform: 'rotate(14deg)',
                        }}
                        clip={THORN}
                        fill={bright}
                        glow={accent}
                    />
                    <Shape
                        style={{
                            left: '-1.6em',
                            top: 'calc(50% + 0.15em)',
                            width: '1.9em',
                            height: '0.45em',
                            transform: 'rotate(-18deg)',
                        }}
                        clip={THORN}
                        fill={DARK}
                        glow={accent}
                    />
                    <Shape
                        style={{
                            right: '-2em',
                            top: 'calc(50% - 0.1em)',
                            width: '2.3em',
                            height: '0.55em',
                            transform: 'rotate(180deg)',
                        }}
                        clip={THORN}
                        fill={bright}
                        glow={accent}
                    />
                    {/* Vortex. */}
                    <Deco
                        style={{
                            right: '-1.5em',
                            top: '-1.6em',
                            width: '3.4em',
                            height: '3.4em',
                            borderRadius: '50%',
                            background: `radial-gradient(circle, #05010C 0 24%, transparent 25%), conic-gradient(from 20deg, ${accent}, transparent 22%, ${withAlpha(accent, 0.8)} 40%, transparent 58%, ${accent} 76%, transparent 92%, ${accent})`,
                            boxShadow: `0 0 0.8em ${withAlpha(accent, 0.55)}`,
                            ...mask('radial-gradient(circle, #000 0 69%, transparent 70%)'),
                        }}
                    />
                    <Deco
                        style={{
                            right: '-0.85em',
                            top: '-0.95em',
                            width: '2.1em',
                            height: '2.1em',
                            borderRadius: '50%',
                            background: `conic-gradient(from 200deg, transparent, ${withAlpha('#FFFFFF', 0.7)} 18%, transparent 35%, ${withAlpha(accent, 0.9)} 60%, transparent 80%)`,
                            ...mask('radial-gradient(circle, transparent 0 34%, #000 36% 69%, transparent 70%)'),
                        }}
                    />
                </>
            }
            iconFrame={(img) => (
                <span
                    style={{
                        display: 'block',
                        width: '4em',
                        height: '4em',
                        boxSizing: 'border-box',
                        padding: '0.2em',
                        borderRadius: '50%',
                        background: `conic-gradient(from 210deg, ${accent}, ${DARK} 30%, ${accent} 55%, ${DARK} 80%, ${accent})`,
                        boxShadow: `0 0 0.6em ${withAlpha(accent, 0.7)}`,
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
                border: `0.08em solid ${withAlpha(accent, 0.55)}`,
                background: withAlpha('#0A0514', 0.6),
                clipPath: chamfer(0.3),
            }}
        />
    );
}
