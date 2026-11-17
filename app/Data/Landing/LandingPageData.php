<?php

declare(strict_types=1);

namespace App\Data\Landing;

use App\Data\Enums\Platform;
use App\Data\Riot\WidgetVariablesData;
use App\Data\Shared\PlatformOptionData;
use App\Data\Widgets\TemplateSummaryData;
use Spatie\LaravelData\Data;

/** Props for Inertia page `Landing`. */
final class LandingPageData extends Data
{
    public function __construct(
        /** @var list<PlatformOptionData> */
        public array $platforms,
        public Platform $defaultPlatform,
        /** @var list<TemplateSummaryData> */
        public array $templates,
        /** Static demo data for the template showcase. */
        public WidgetVariablesData $sampleVariables,
    ) {}
}
