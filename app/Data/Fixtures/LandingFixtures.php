<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\Platform;
use App\Data\Enums\TemplateSlug;
use App\Data\Landing\LandingPageData;
use App\Data\Landing\TryPreviewResponseData;

final class LandingFixtures
{
    public static function page(): LandingPageData
    {
        return new LandingPageData(
            platforms: SharedFixtures::platforms(),
            defaultPlatform: Platform::LA1,
            templates: TemplateFixtures::all(),
            sampleVariables: VariablesFixtures::ranked(),
        );
    }

    public static function tryPreview(TemplateSlug $slug = TemplateSlug::Card): TryPreviewResponseData
    {
        return new TryPreviewResponseData(
            templateSlug: $slug,
            config: TemplateFixtures::defaultConfig($slug),
            variables: VariablesFixtures::master(),
        );
    }
}
