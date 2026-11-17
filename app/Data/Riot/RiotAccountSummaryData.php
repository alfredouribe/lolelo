<?php

declare(strict_types=1);

namespace App\Data\Riot;

use App\Data\Enums\Platform;
use Spatie\LaravelData\Data;

final class RiotAccountSummaryData extends Data
{
    public function __construct(
        public int $id,
        public string $riotId,
        public Platform $platform,
        public bool $verified,
        public ?string $iconUrl,
    ) {}
}
