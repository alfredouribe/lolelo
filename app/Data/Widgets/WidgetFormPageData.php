<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Riot\RiotAccountSummaryData;
use App\Data\Shared\LimitsData;
use Spatie\LaravelData\Data;

/** Props for Inertia pages `Widgets/Create` (widget = null) and `Widgets/Edit`. */
final class WidgetFormPageData extends Data
{
    public function __construct(
        public ?WidgetDetailData $widget,
        /** @var list<TemplateSummaryData> */
        public array $templates,
        /** @var list<RiotAccountSummaryData> */
        public array $riotAccounts,
        public WidgetOptionsData $options,
        public LimitsData $limits,
    ) {}
}
