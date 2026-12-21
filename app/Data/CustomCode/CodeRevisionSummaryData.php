<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use Spatie\LaravelData\Data;

/** CR-004: one entry of the "Versiones" panel, without the code (AC-007-14). */
final class CodeRevisionSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $createdAt,
        /** html + css. */
        public int $sizeBytes,
    ) {}
}
