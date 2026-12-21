<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use App\Data\Enums\CodeSource;
use App\Data\Enums\DiagnosticSeverity;
use Spatie\LaravelData\Data;

/** CR-004: one compile error or sanitizer warning, positioned in the user's code. */
final class CodeDiagnosticData extends Data
{
    public function __construct(
        public DiagnosticSeverity $severity,
        public CodeSource $source,
        /** 1-based. */
        public int $line,
        /** 1-based, in characters (not bytes). */
        public int $column,
        /** Machine code, e.g. UNKNOWN_VARIABLE. */
        public string $code,
        /** Already translated. */
        public string $message,
    ) {}
}
