<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum RiotRegion: string
{
    case Americas = 'americas';
    case Europe = 'europe';
    case Asia = 'asia';
    case Sea = 'sea';
}
