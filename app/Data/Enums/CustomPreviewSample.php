<?php

declare(strict_types=1);

namespace App\Data\Enums;

/** CR-004: example players of the editor preview (AC-007-08). */
enum CustomPreviewSample: string
{
    case Ranked = 'ranked';
    case Apex = 'apex';
    case Unranked = 'unranked';
    case Losing = 'losing';
}
