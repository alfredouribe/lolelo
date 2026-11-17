<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum Tier: string
{
    case Iron = 'IRON';
    case Bronze = 'BRONZE';
    case Silver = 'SILVER';
    case Gold = 'GOLD';
    case Platinum = 'PLATINUM';
    case Emerald = 'EMERALD';
    case Diamond = 'DIAMOND';
    case Master = 'MASTER';
    case Grandmaster = 'GRANDMASTER';
    case Challenger = 'CHALLENGER';
}
