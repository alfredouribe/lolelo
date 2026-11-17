<?php

declare(strict_types=1);

namespace App\Data\Shared;

use App\Data\Enums\Locale;
use Spatie\LaravelData\Data;

final class AuthUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $avatarUrl,
        public Locale $locale,
    ) {}
}
