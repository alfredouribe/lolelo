<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum TemplateSlug: string
{
    case CompactLine = 'compact-line';
    case Card = 'card';
    case BadgeOnly = 'badge-only';
    case Vertical = 'vertical';
}
