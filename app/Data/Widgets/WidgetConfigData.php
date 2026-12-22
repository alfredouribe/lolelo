<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\FontFamily;
use App\Data\Enums\Locale;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
use App\Data\Enums\WidgetSize;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\MultipleOf;
use Spatie\LaravelData\Data;

/**
 * No-code widget configuration (stored in widgets.config and templates.default_config).
 */
final class WidgetConfigData extends Data
{
    public function __construct(
        /** @var list<WidgetField> Render order where the template allows it. */
        #[Min(1), Max(10)]
        public array $visibleFields,
        public WidgetColorsData $colors,
        public FontFamily $fontFamily,
        public WidgetSize $size,
        public TextAlign $align,
        /** When true, colors.background is ignored and html/body stay transparent. */
        public bool $transparentBackground,
        /** Language of the widget labels (rank_label, queue_label). */
        public Locale $locale,
        /** Percent applied to the riot_id font size on top of `size` (CR-009). Missing in stored JSON → 100. */
        #[Between(50, 150), MultipleOf(5)]
        public int $nameScale = 100,
    ) {}

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'visibleFields.*' => ['distinct', Rule::enum(WidgetField::class)],
        ];
    }
}
