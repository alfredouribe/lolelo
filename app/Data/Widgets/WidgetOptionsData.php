<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\FontFamily;
// Aliased: bare "Locale"/"Queue" collide with global \Locale (intl) and the Queue facade alias in the TS transformer.
use App\Data\Enums\Locale as LocaleEnum;
use App\Data\Enums\Queue as QueueEnum;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
use App\Data\Enums\WidgetSize;
use Spatie\LaravelData\Data;

/** Allowed values for the editor controls. Labels come from frontend i18n keyed by value. */
final class WidgetOptionsData extends Data
{
    public function __construct(
        /** @var list<QueueEnum> */
        public array $queues,
        /** @var list<WidgetField> */
        public array $fields,
        /** @var list<FontFamily> */
        public array $fonts,
        /** @var list<WidgetSize> */
        public array $sizes,
        /** @var list<TextAlign> */
        public array $aligns,
        /** @var list<LocaleEnum> */
        public array $locales,
    ) {}
}
