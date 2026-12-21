<?php

declare(strict_types=1);

namespace App\Riot\Dto;

/** Internal (not contract): account-v1 AccountDto. */
final readonly class AccountDto
{
    public function __construct(
        public string $puuid,
        public string $gameName,
        public string $tagLine,
    ) {}
}
