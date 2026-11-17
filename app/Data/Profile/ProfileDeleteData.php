<?php

declare(strict_types=1);

namespace App\Data\Profile;

use Spatie\LaravelData\Data;

/**
 * Request for DELETE /profile (profile.destroy).
 * `confirmation` must equal the authenticated user's email (checked in the controller).
 */
final class ProfileDeleteData extends Data
{
    public function __construct(
        public string $confirmation,
    ) {}
}
