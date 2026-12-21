<?php

declare(strict_types=1);

namespace App\Data\Enums;

/** CR-004: where the editor preview takes its data from (AC-007-08). */
enum CustomPreviewSource: string
{
    case Sample = 'sample';
    case Player = 'player';
}
