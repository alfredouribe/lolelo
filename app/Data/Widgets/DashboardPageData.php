<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Riot\RiotAccountSummaryData;
use App\Data\Shared\LimitsData;
use Spatie\LaravelData\Data;

/** Props for Inertia page `Dashboard/Index`. */
final class DashboardPageData extends Data
{
    public function __construct(
        /** @var list<WidgetSummaryData> */
        public array $widgets,
        /** @var list<RiotAccountSummaryData> */
        public array $riotAccounts,
        public LimitsData $limits,
    ) {}
}
