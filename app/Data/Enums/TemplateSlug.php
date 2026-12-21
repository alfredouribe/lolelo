<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum TemplateSlug: string
{
    case CompactLine = 'compact-line';
    case Card = 'card';
    case BadgeOnly = 'badge-only';
    case Vertical = 'vertical';
    // CR-005 (v0.4.0)
    case Neon = 'neon';
    case Esports = 'esports';
    case Glass = 'glass';
    case Split = 'split';
    // CR-006 (v0.5.0)
    case Clockwork = 'clockwork';
    case Abyss = 'abyss';
    case Stripes = 'stripes';
    case Forge = 'forge';
    case Circuit = 'circuit';
    case Spectral = 'spectral';
}
