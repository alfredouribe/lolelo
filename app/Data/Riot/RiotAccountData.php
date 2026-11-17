<?php

declare(strict_types=1);

namespace App\Data\Riot;

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use Spatie\LaravelData\Data;

final class RiotAccountData extends Data
{
    public function __construct(
        public int $id,
        public string $gameName,
        public string $tagLine,
        public string $riotId,
        public Platform $platform,
        public RiotRegion $region,
        public ?int $level,
        public ?string $iconUrl,
        public ?string $verifiedAt,
        public ?RiotAccountVerificationData $verification,
        /** False when another user already verified this PUUID. */
        public bool $canVerify,
        public ?string $lastSyncedAt,
        public ?ErrorCode $lastSyncError,
        public int $widgetsCount,
    ) {}
}
