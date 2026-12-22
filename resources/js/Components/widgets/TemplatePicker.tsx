import { TEMPLATES } from '@/render/templates';
import { SAMPLE_VARIABLES } from '@/render/templates/samples';
import type { TemplateSlug, TemplateSummaryData } from '@/types/generated';

type Props = {
    templates: TemplateSummaryData[];
    value: TemplateSlug;
    onChange: (slug: TemplateSlug) => void;
    label: string;
};

/** 4 cards with a live miniature of each template (its default config + sample data), AC-004-04. */
export default function TemplatePicker({ templates, value, onChange, label }: Props) {
    return (
        <fieldset className="flex flex-col gap-2">
            <legend className="mb-2 text-sm font-medium">{label}</legend>
            <div className="grid grid-cols-2 gap-3">
                {templates.map((template) => {
                    const Template = TEMPLATES[template.slug];
                    const selected = template.slug === value;

                    return (
                        <label
                            key={template.slug}
                            className={`has-[:focus-visible]:ring-brand-400 flex cursor-pointer flex-col gap-2 rounded-xl border p-3 transition-colors has-[:focus-visible]:ring-2 ${
                                selected ? 'border-brand-500 bg-brand-500/10' : 'border-ink-800 hover:border-ink-600'
                            }`}
                        >
                            <input
                                type="radio"
                                name="templateSlug"
                                value={template.slug}
                                checked={selected}
                                onChange={() => onChange(template.slug)}
                                className="sr-only"
                            />
                            <span
                                aria-hidden="true"
                                className="bg-ink-800/70 pointer-events-none flex h-20 items-center justify-center overflow-hidden rounded-lg"
                            >
                                <span className="origin-center scale-[0.45]">
                                    <Template
                                        config={{ ...template.defaultConfig, size: 'md' }}
                                        variables={SAMPLE_VARIABLES.ranked}
                                    />
                                </span>
                            </span>
                            <span className="text-sm font-semibold">{template.name}</span>
                            {template.description && (
                                <span className="text-ink-400 text-xs">{template.description}</span>
                            )}
                        </label>
                    );
                })}
            </div>
        </fieldset>
    );
}
