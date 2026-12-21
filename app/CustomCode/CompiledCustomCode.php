<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\Data\Enums\DiagnosticSeverity;
use App\TemplateEngine\CompiledTemplate;
use App\TemplateEngine\Diagnostic;

/**
 * Output of CompileCustomCode. With an error nothing is set and the code cannot be saved; with
 * warnings only it can (AC-009-04).
 */
final readonly class CompiledCustomCode
{
    /** @param list<Diagnostic> $diagnostics errors and warnings, HTML first, by position */
    public function __construct(
        public ?string $html,
        public ?string $css,
        public ?CompiledTemplate $template,
        public array $diagnostics,
    ) {}

    public function ok(): bool
    {
        return $this->template !== null && $this->errors() === [];
    }

    /** @return list<Diagnostic> */
    public function errors(): array
    {
        return array_values(array_filter($this->diagnostics, fn (Diagnostic $d) => $d->severity === DiagnosticSeverity::Error));
    }

    /** @return list<Diagnostic> */
    public function warnings(): array
    {
        return array_values(array_filter($this->diagnostics, fn (Diagnostic $d) => $d->severity === DiagnosticSeverity::Warning));
    }
}
