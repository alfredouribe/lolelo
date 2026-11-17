<?php

declare(strict_types=1);

namespace App\Data\Riot;

use App\Data\Shared\LimitsData;
use App\Data\Shared\PlatformOptionData;
use Spatie\LaravelData\Data;

/** Props for Inertia page `RiotAccounts/Index`. */
final class RiotAccountsPageData extends Data
{
    public function __construct(
        /** @var list<RiotAccountData> */
        public array $accounts,
        /** @var list<PlatformOptionData> */
        public array $platforms,
        public LimitsData $limits,
    ) {}
}
