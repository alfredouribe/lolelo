<?php

declare(strict_types=1);

namespace App\Data\Shared;

use Spatie\LaravelData\Data;

final class LimitsData extends Data
{
    public function __construct(
        public int $maxWidgets,
        public int $maxRiotAccounts,
        public int $widgetsCount,
        public int $riotAccountsCount,
    ) {}
}
