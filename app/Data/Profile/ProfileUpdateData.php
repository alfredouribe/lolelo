<?php

declare(strict_types=1);

namespace App\Data\Profile;

use App\Data\Enums\Locale;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/** Request for PATCH /profile (profile.update). */
final class ProfileUpdateData extends Data
{
    public function __construct(
        #[Min(1), Max(60)]
        public string $name,
        public Locale $locale,
    ) {}
}
