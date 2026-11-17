<?php

declare(strict_types=1);

namespace App\Data\Riot;

use Spatie\LaravelData\Data;

/** An ownership verification in progress (see feature 002). */
final class RiotAccountVerificationData extends Data
{
    public function __construct(
        public int $iconId,
        public string $iconUrl,
        public string $requestedAt,
        public string $expiresAt,
    ) {}
}
