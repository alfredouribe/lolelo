<?php

declare(strict_types=1);

namespace App\Data\Shared;

use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use Spatie\LaravelData\Data;

final class PlatformOptionData extends Data
{
    public function __construct(
        public Platform $value,
        /** Translated, e.g. "Latinoamérica Norte (LA1)". */
        public string $label,
        public RiotRegion $region,
    ) {}
}
