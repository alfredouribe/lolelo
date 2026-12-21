<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\Platform;
use App\Data\Shared\LimitsData;
use App\Data\Shared\PlatformOptionData;
use Spatie\LaravelData\Data;

/** Props for Inertia pages `Widgets/Create` (widget = null) and `Widgets/Edit`. */
final class WidgetFormPageData extends Data
{
    public function __construct(
        public ?WidgetDetailData $widget,
        /** @var list<TemplateSummaryData> */
        public array $templates,
        /** @var list<PlatformOptionData> */
        public array $platforms,
        /** Preselected in the player search when creating (LA1). */
        public Platform $defaultPlatform,
        public WidgetOptionsData $options,
        public LimitsData $limits,
    ) {}
}
