<?php

declare(strict_types=1);

namespace App\Data\Riot;

use App\Data\Enums\WidgetStatus;
use Spatie\LaravelData\Data;

/** JSON response of riot-accounts.variables, used by the widget editor preview. */
final class VariablesPreviewData extends Data
{
    public function __construct(
        public WidgetStatus $status,
        public ?WidgetVariablesData $variables,
    ) {}
}
