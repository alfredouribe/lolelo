<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum StreakType: string
{
    case Win = 'win';
    case Loss = 'loss';
}
