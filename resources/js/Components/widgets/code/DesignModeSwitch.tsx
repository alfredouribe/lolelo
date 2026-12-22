import { useT } from '@/i18n';
import type { WidgetMode } from '@/types/generated';

type Props = {
    value: WidgetMode;
    onChange: (mode: WidgetMode) => void;
    /** Kill switch off (AC-007-02): "Código" is hidden unless the widget already is custom. */
    customAvailable: boolean;
};

/** "Plantilla | Código (beta)" (AC-007-01/03). Switching never deletes the code. */
export default function DesignModeSwitch({ value, onChange, customAvailable }: Props) {
    const t = useT();
    const modes: WidgetMode[] = customAvailable || value === 'custom' ? ['template', 'custom'] : ['template'];
    if (modes.length === 1) return null;

    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="text-ink-300 mb-2 text-sm font-medium">{t('code.mode.label')}</legend>
            <div className="border-ink-700 inline-flex w-fit overflow-hidden rounded-lg border" role="radiogroup">
                {modes.map((mode) => (
                    <label
                        key={mode}
                        className={`has-[:focus-visible]:ring-brand-400 flex cursor-pointer items-center gap-2 px-4 py-1.5 text-sm has-[:focus-visible]:ring-2 ${
                            value === mode ? 'bg-brand-500 text-ink-950' : 'text-ink-300 hover:bg-ink-800'
                        }`}
                    >
                        <input
                            type="radio"
                            name="design-mode"
                            value={mode}
                            checked={value === mode}
                            onChange={() => onChange(mode)}
                            className="sr-only"
                        />
                        {t(`code.mode.${mode}`)}
                        {mode === 'custom' && (
                            <span
                                className={`rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase ${
                                    value === mode ? 'bg-ink-950/20' : 'bg-brand-500/15 text-brand-300'
                                }`}
                            >
                                {t('code.beta')}
                            </span>
                        )}
                    </label>
                ))}
            </div>
            {value === 'custom' && <p className="text-ink-500 text-xs">{t('code.betaHint')}</p>}
        </fieldset>
    );
}
