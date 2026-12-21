import { forwardRef } from 'react';

/** CodeMirror stand-in for jsdom: a textarea with the same props. */
const CodeEditorMock = forwardRef<
    unknown,
    { value: string; onChange: (v: string) => void; label: string; language: string; readOnly?: boolean }
>(function CodeEditorMock({ value, onChange, label, language, readOnly }, _ref) {
    return (
        <textarea
            aria-label={label}
            data-testid={`code-editor-${language}`}
            value={value}
            readOnly={readOnly}
            onChange={(e) => onChange(e.target.value)}
        />
    );
});

export default CodeEditorMock;
