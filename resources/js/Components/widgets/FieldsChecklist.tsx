import { useT } from '@/i18n';
import type { WidgetField } from '@/types/generated';

type Props = {
    all: WidgetField[];
    value: WidgetField[];
    onChange: (fields: WidgetField[]) => void;
    /** Server error for visibleFields, if any. */
    error?: string;
};

/**
 * Visible fields: checkbox per field plus up/down buttons to reorder the checked ones
 * (keyboard accessible, no drag & drop). At least one field stays checked.
 */
export default function FieldsChecklist({ all, value, onChange, error }: Props) {
    const t = useT();
    const ordered = [...value, ...all.filter((f) => !value.includes(f))];

    const toggle = (field: WidgetField, on: boolean) => {
        onChange(on ? [...value, field] : value.filter((f) => f !== field));
    };

    const move = (index: number, delta: -1 | 1) => {
        const target = index + delta;
        const a = value[index];
        const b = value[target];
        if (a === undefined || b === undefined) return;
        const next = [...value];
        next[index] = b;
        next[target] = a;
        onChange(next);
    };

    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="text-sm font-medium">{t('editor.fields')}</legend>
            <p className="text-xs text-neutral-500">{t('editor.fieldsHint')}</p>
            <ul className="flex flex-col gap-1">
                {ordered.map((field) => {
                    const index = value.indexOf(field);
                    const checked = index !== -1;
                    const label = t(`editor.field.${field}`);

                    return (
                        <li key={field} className="flex items-center gap-2 rounded-md px-2 py-1 hover:bg-neutral-900">
                            <label className="flex flex-1 items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={checked}
                                    disabled={checked && value.length === 1}
                                    onChange={(e) => toggle(field, e.target.checked)}
                                    className="accent-amber-500"
                                />
                                <span className={checked ? '' : 'text-neutral-500'}>{label}</span>
                            </label>
                            {checked && (
                                <span className="flex gap-1">
                                    <button
                                        type="button"
                                        onClick={() => move(index, -1)}
                                        disabled={index === 0}
                                        aria-label={t('editor.moveUp', { field: label })}
                                        className="rounded px-1.5 text-neutral-400 hover:bg-neutral-800 hover:text-white disabled:opacity-30"
                                    >
                                        ↑
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => move(index, 1)}
                                        disabled={index === value.length - 1}
                                        aria-label={t('editor.moveDown', { field: label })}
                                        className="rounded px-1.5 text-neutral-400 hover:bg-neutral-800 hover:text-white disabled:opacity-30"
                                    >
                                        ↓
                                    </button>
                                </span>
                            )}
                        </li>
                    );
                })}
            </ul>
            {error && <p className="text-sm text-red-400">{error}</p>}
        </fieldset>
    );
}
