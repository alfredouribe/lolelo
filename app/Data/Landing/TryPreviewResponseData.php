<?php

declare(strict_types=1);

namespace App\Data\Landing;

use App\Data\Enums\TemplateSlug;
use App\Data\Riot\WidgetVariablesData;
use App\Data\Widgets\WidgetConfigData;
use Spatie\LaravelData\Data;

final class TryPreviewResponseData extends Data
{
    public function __construct(
        public TemplateSlug $templateSlug,
        /** The template's default config. */
        public WidgetConfigData $config,
        public WidgetVariablesData $variables,
    ) {}
}
