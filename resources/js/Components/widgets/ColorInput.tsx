import { useEffect, useId, useState } from 'react';

const HEX = /^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/;

type Props = { label: string; value: string; onChange: (hex: string) => void; error?: string };

/**
 * Color picker (#RRGGBB) + hex text field that also accepts #RRGGBBAA. Picking a color keeps the
 * alpha suffix, so a semi-transparent background stays semi-transparent.
 */
export default function ColorInput({ label, value, onChange, error }: Props) {
    const id = useId();
    const errorId = useId();
    const [text, setText] = useState(value);

    useEffect(() => setText(value), [value]);

    const alpha = value.length === 9 ? value.slice(7) : '';

    return (
        <div className="flex flex-col gap-1">
            <label htmlFor={id} className="text-xs text-neutral-400">
                {label}
            </label>
            <div className="flex items-center gap-2">
                <input
                    type="color"
                    // Mouse shortcut only: the hex field is the labelled, keyboard-accessible control.
                    aria-hidden="true"
                    tabIndex={-1}
                    value={value.slice(0, 7).toLowerCase()}
                    onChange={(e) => onChange(`${e.target.value.toUpperCase()}${alpha}`)}
                    className="h-8 w-10 cursor-pointer rounded border border-neutral-700 bg-transparent"
                />
                <input
                    id={id}
                    value={text}
                    maxLength={9}
                    spellCheck={false}
                    onChange={(e) => {
                        setText(e.target.value);
                        if (HEX.test(e.target.value)) onChange(e.target.value.toUpperCase());
                    }}
                    onBlur={() => setText(value)}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? errorId : undefined}
                    className="w-28 rounded-md border border-neutral-700 bg-neutral-900 px-2 py-1 font-mono text-xs uppercase focus:border-amber-500 focus:outline-none"
                />
            </div>
            {error && (
                <p id={errorId} className="text-xs text-red-400">
                    {error}
                </p>
            )}
        </div>
    );
}
