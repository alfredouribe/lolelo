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
                            className={`flex cursor-pointer flex-col gap-2 rounded-xl border p-3 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-amber-400 ${
                                selected
                                    ? 'border-amber-500 bg-amber-500/10'
                                    : 'border-neutral-800 hover:border-neutral-600'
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
                                className="pointer-events-none flex h-20 items-center justify-center overflow-hidden rounded-lg bg-neutral-800/70"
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
                                <span className="text-xs text-neutral-400">{template.description}</span>
                            )}
                        </label>
                    );
                })}
            </div>
        </fieldset>
    );
}
