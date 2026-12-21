<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use App\Data\Enums\TemplateSlug;
use Spatie\LaravelData\Data;

/** CR-004: "Empezar desde template" (AC-007-09): a system template rewritten in HTML/CSS for the engine. */
final class CodeStarterData extends Data
{
    public function __construct(
        public TemplateSlug $slug,
        public string $name,
        public string $html,
        public string $css,
    ) {}
}
