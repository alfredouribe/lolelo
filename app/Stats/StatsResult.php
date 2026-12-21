<?php

declare(strict_types=1);

namespace App\Stats;

use App\Data\Enums\WidgetStatus;
use App\Data\Riot\WidgetVariablesData;

final readonly class StatsResult
{
    public function __construct(
        public WidgetStatus $status,
        public ?WidgetVariablesData $variables,
    ) {}
}
