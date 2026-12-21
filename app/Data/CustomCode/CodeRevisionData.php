<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use Spatie\LaravelData\Data;

/** CR-004: widgets.revisions.show — the code of one revision, loaded into the editor unsaved (AC-007-14). */
final class CodeRevisionData extends Data
{
    public function __construct(
        public int $id,
        public string $createdAt,
        public string $html,
        public string $css,
    ) {}
}
