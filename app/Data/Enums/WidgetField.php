<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum WidgetField: string
{
    case Icon = 'icon';
    case RiotId = 'riot_id';
    case Level = 'level';
    case Emblem = 'emblem';
    case Rank = 'rank';
    case Lp = 'lp';
    case WinsLosses = 'wins_losses';
    case Winrate = 'winrate';
    case Streak = 'streak';
    case QueueLabel = 'queue_label';
}
