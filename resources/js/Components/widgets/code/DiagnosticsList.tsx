import { useT } from '@/i18n';
import type { CodeSource, DiagnosticSeverity } from '@/types/generated';

export type ListedDiagnostic = {
    source: CodeSource;
    line: number;
    column: number;
    message: string;
    severity: DiagnosticSeverity;
};

/** Errors in red and warnings in amber under the editor; a click goes to the line (AC-007-06). */
export default function DiagnosticsList({
    items,
    onGo,
}: {
    items: ListedDiagnostic[];
    onGo: (item: ListedDiagnostic) => void;
}) {
    const t = useT();

    if (items.length === 0) {
        return (
            <p className="text-xs text-emerald-400" data-testid="diagnostics-empty">
                ✓ {t('code.noProblems')}
            </p>
        );
    }

    return (
        <ul
            className="flex max-h-40 flex-col gap-1 overflow-y-auto text-xs"
            aria-label={t('code.diagnostics')}
            data-testid="diagnostics"
        >
            {items.map((d, i) => (
                <li key={`${d.source}-${d.line}-${d.column}-${i}`}>
                    <button
                        type="button"
                        onClick={() => onGo(d)}
                        className={`flex w-full items-start gap-2 rounded px-2 py-1 text-left hover:bg-neutral-800 ${
                            d.severity === 'error' ? 'text-red-300' : 'text-amber-300'
                        }`}
                    >
                        <span aria-hidden="true">{d.severity === 'error' ? '✕' : '⚠'}</span>
                        <span className="shrink-0 font-mono text-neutral-500">
                            {d.source.toUpperCase()} {d.line}:{d.column}
                        </span>
                        <span>{d.message}</span>
                    </button>
                </li>
            ))}
        </ul>
    );
}
