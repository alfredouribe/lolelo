<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use RuntimeException;

final class TemplateSyntaxException extends RuntimeException
{
    /** @param non-empty-list<Diagnostic> $diagnostics */
    public function __construct(public readonly array $diagnostics)
    {
        parent::__construct(sprintf('%d template error(s), first: %s at %d:%d', count($diagnostics), $diagnostics[0]->code, $diagnostics[0]->line, $diagnostics[0]->column));
    }
}
