<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\TemplateEngine\Diagnostic;

/** Output of CssSanitizer: the safe CSS and what was removed or changed (or why it failed). */
final readonly class SanitizedCss
{
    /** @param list<Diagnostic> $diagnostics */
    public function __construct(
        public string $css,
        public array $diagnostics,
    ) {}
}
