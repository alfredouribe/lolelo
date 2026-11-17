<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;

/** Hex colors, #RRGGBB or #RRGGBBAA. */
final class WidgetColorsData extends Data
{
    private const HEX = '/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/';

    public function __construct(
        #[Regex(self::HEX)]
        public string $text,
        #[Regex(self::HEX)]
        public string $accent,
        #[Regex(self::HEX)]
        public string $background,
        #[Regex(self::HEX)]
        public string $win,
        #[Regex(self::HEX)]
        public string $loss,
    ) {}
}
