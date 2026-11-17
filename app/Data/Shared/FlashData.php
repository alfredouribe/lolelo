<?php

declare(strict_types=1);

namespace App\Data\Shared;

use Spatie\LaravelData\Data;

/** Flash messages, already translated by the backend. */
final class FlashData extends Data
{
    public function __construct(
        public ?string $success,
        public ?string $error,
    ) {}
}
