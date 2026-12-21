<?php

declare(strict_types=1);

namespace App\Data\Enums;

/** CR-004: errors block saving; warnings (e.g. something the sanitizer removed) do not. */
enum DiagnosticSeverity: string
{
    case Error = 'error';
    case Warning = 'warning';
}
