<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum Queue: string
{
    case RankedSolo = 'RANKED_SOLO_5x5';
    case RankedFlex = 'RANKED_FLEX_SR';

    /** Numeric queueId used by match-v5. */
    public function queueId(): int
    {
        return match ($this) {
            self::RankedSolo => 420,
            self::RankedFlex => 440,
        };
    }
}
