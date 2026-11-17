<?php

declare(strict_types=1);

namespace App\Data\Shared;

use App\Data\Enums\ErrorCode;
use Spatie\LaravelData\Data;

/** Error body for JSON endpoints (validation errors use Laravel's standard 422). */
final class ErrorData extends Data
{
    public function __construct(
        public ErrorCode $code,
        public string $message,
        /** Seconds until retry is allowed, for RATE_LIMITED / RIOT_RATE_LIMITED. */
        public ?int $retryAfter,
    ) {}
}
