<?php

declare(strict_types=1);

namespace App\Data\Shared;

use Spatie\LaravelData\Data;

final class AuthData extends Data
{
    public function __construct(
        public ?AuthUserData $user,
    ) {}
}
