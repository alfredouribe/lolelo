<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use App\Data\Enums\TemplateVariableType;
use Spatie\LaravelData\Data;

/** CR-004 / AC-008-10: a template variable as documented in the editor (autocomplete + hover). */
final class TemplateVariableDocData extends Data
{
    public function __construct(
        public string $name,
        public TemplateVariableType $type,
        public bool $nullable,
        public string $description,
        public string $example,
    ) {}
}
