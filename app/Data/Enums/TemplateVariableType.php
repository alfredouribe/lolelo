<?php

declare(strict_types=1);

namespace App\Data\Enums;

/** CR-004 / 008: value type of a template variable, for the editor's autocomplete. */
enum TemplateVariableType: string
{
    case String = 'string';
    case Number = 'number';
    case Boolean = 'boolean';
    case Url = 'url';
    case Datetime = 'datetime';
}
