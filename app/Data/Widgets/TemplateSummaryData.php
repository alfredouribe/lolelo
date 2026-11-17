<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\TemplateSlug;
use Spatie\LaravelData\Data;

final class TemplateSummaryData extends Data
{
    public function __construct(
        public TemplateSlug $slug,
        public string $name,
        public ?string $description,
        public int $version,
        public WidgetConfigData $defaultConfig,
    ) {}
}
