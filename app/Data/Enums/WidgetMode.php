<?php

declare(strict_types=1);

namespace App\Data\Enums;

/** CR-004: a widget is drawn by a system template or by the user's own code (template_id null). */
enum WidgetMode: string
{
    case Template = 'template';
    case Custom = 'custom';
}
