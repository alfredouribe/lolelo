<?php

declare(strict_types=1);

namespace App\Data\Players;

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use Spatie\LaravelData\Data;

/**
 * The LoL player a widget follows (CR-002). Players are an internal shared cache with no owner;
 * this DTO is only sent to the widget's owner, never on the render domain (C-SEC-3).
 */
final class PlayerData extends Data
{
    public function __construct(
        /** `gameName#tagLine`, Riot's canonical casing. */
        public string $riotId,
        public string $gameName,
        /** Without "#". */
        public string $tagLine,
        public Platform $platform,
        public RiotRegion $region,
        public ?int $level,
        /** Versioned Data Dragon URL. */
        public ?string $iconUrl,
        public ?string $lastSyncedAt,
        public ?ErrorCode $lastSyncError,
    ) {}
}
