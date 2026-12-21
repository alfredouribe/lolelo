<?php

declare(strict_types=1);

namespace App\Data\Landing;

use App\Data\Enums\Locale;
use Spatie\LaravelData\Data;

/** Body of POST /locale (locale.update, CR-007): the landing language chosen by a guest. */
final class UpdateLocaleData extends Data
{
    public function __construct(
        public Locale $locale,
    ) {}
}
