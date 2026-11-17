<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum WidgetStatus: string
{
    case Ok = 'ok';
    case Stale = 'stale';
    case Pending = 'pending';
    case Unavailable = 'unavailable';
    case Disabled = 'disabled';
}
