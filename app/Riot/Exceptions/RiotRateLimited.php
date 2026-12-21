<?php

declare(strict_types=1);

namespace App\Riot\Exceptions;

/** Our Riot quota is exhausted (local limiter or Riot 429). */
final class RiotRateLimited extends RiotException
{
    public function __construct(public readonly int $retryAfter, string $message = 'Riot rate limit reached.')
    {
        parent::__construct($message);
    }
}
