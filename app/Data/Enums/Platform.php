<?php

declare(strict_types=1);

namespace App\Data\Enums;

/**
 * LoL platform (shard) where a summoner lives. Used for platform-routed
 * endpoints (summoner-v4, league-v4). See specs/glossary.md.
 */
enum Platform: string
{
    case LA1 = 'LA1';
    case LA2 = 'LA2';
    case NA1 = 'NA1';
    case BR1 = 'BR1';
    case EUW1 = 'EUW1';
    case EUN1 = 'EUN1';
    case TR1 = 'TR1';
    case RU = 'RU';
    case ME1 = 'ME1';
    case KR = 'KR';
    case JP1 = 'JP1';
    case OC1 = 'OC1';
    case SG2 = 'SG2';
    case TW2 = 'TW2';
    case VN2 = 'VN2';

    /** Regional routing value for account-v1 / match-v5. */
    public function region(): RiotRegion
    {
        return match ($this) {
            self::LA1, self::LA2, self::NA1, self::BR1 => RiotRegion::Americas,
            self::EUW1, self::EUN1, self::TR1, self::RU, self::ME1 => RiotRegion::Europe,
            self::KR, self::JP1 => RiotRegion::Asia,
            self::OC1, self::SG2, self::TW2, self::VN2 => RiotRegion::Sea,
        };
    }
}
