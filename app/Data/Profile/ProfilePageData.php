<?php

declare(strict_types=1);

namespace App\Data\Profile;

// Aliased: a bare "Locale" in docblocks collides with PHP's global \Locale (intl) in the TS transformer.
use App\Data\Enums\Locale as LocaleEnum;
use App\Data\Shared\AuthUserData;
use Spatie\LaravelData\Data;

/** Props for Inertia page `Profile/Edit`. */
final class ProfilePageData extends Data
{
    public function __construct(
        public AuthUserData $user,
        /** @var list<LocaleEnum> */
        public array $locales,
    ) {}
}
