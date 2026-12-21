import { useT } from '@/i18n';
import { TEMPLATES } from '@/render/templates';
import type { TemplateSummaryData, WidgetVariablesData } from '@/types/generated';

type Props = { templates: TemplateSummaryData[]; sample: WidgetVariablesData };

/** The 4 templates with static demo data (AC-006-01), on a checkerboard to show transparency. */
export default function TemplateShowcase({ templates, sample }: Props) {
    const t = useT();

    return (
        <section className="flex flex-col gap-6" aria-labelledby="showcase-title">
            <div>
                <h2 id="showcase-title" className="text-2xl font-bold tracking-tight">
                    {t('landing.showcaseTitle')}
                </h2>
                <p className="mt-1 text-neutral-400">{t('landing.showcaseSubtitle')}</p>
            </div>
            <ul className="grid gap-4 sm:grid-cols-2">
                {templates.map((template) => {
                    const Template = TEMPLATES[template.slug];
                    return (
                        <li
                            key={template.slug}
                            className="flex flex-col gap-3 rounded-xl border border-neutral-800 p-4"
                        >
                            <div
                                className="flex min-h-44 items-center justify-center overflow-hidden rounded-lg p-4"
                                style={{
                                    backgroundImage:
                                        'conic-gradient(#1f1f23 25%, #2a2a30 0 50%, #1f1f23 0 75%, #2a2a30 0)',
                                    backgroundSize: '24px 24px',
                                }}
                            >
                                <Template config={template.defaultConfig} variables={sample} />
                            </div>
                            <div>
                                <h3 className="font-semibold">{template.name}</h3>
                                {template.description && (
                                    <p className="text-sm text-neutral-400">{template.description}</p>
                                )}
                            </div>
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}
