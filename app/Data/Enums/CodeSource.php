<?php

declare(strict_types=1);

namespace App\Data\Enums;

/** CR-004: which editor tab a diagnostic belongs to. */
enum CodeSource: string
{
    case Html = 'html';
    case Css = 'css';
}
