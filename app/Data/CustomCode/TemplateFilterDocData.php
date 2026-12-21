<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use Spatie\LaravelData\Data;

/** CR-004 / AC-008-10: a template filter as documented in the editor. */
final class TemplateFilterDocData extends Data
{
    public function __construct(
        public string $name,
        /** e.g. `percent:decimals?`. */
        public string $signature,
        public string $description,
        public string $example,
    ) {}
}
