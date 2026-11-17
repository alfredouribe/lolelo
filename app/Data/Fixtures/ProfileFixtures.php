<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\Locale;
use App\Data\Profile\ProfilePageData;

final class ProfileFixtures
{
    public static function page(): ProfilePageData
    {
        return new ProfilePageData(
            user: SharedFixtures::authUser(),
            locales: Locale::cases(),
        );
    }
}
