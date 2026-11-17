<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\FontFamily;
use App\Data\Enums\Locale;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
use App\Data\Enums\WidgetSize;
use App\Data\Widgets\TemplateSummaryData;
use App\Data\Widgets\WidgetColorsData;
use App\Data\Widgets\WidgetConfigData;

/**
 * The four system templates of Phase 1 (feature 004). These defaults are also the
 * reference for the TemplateSeeder: the seeder must produce the same default_config.
 */
final class TemplateFixtures
{
    public static function defaultConfig(TemplateSlug $slug): WidgetConfigData
    {
        $colors = new WidgetColorsData(
            text: '#F5F5F5',
            accent: '#C8AA6E',
            background: '#0A0A0FCC',
            win: '#3FB950',
            loss: '#F85149',
        );

        return match ($slug) {
            TemplateSlug::CompactLine => new WidgetConfigData(
                visibleFields: [WidgetField::Emblem, WidgetField::Rank, WidgetField::Lp, WidgetField::WinsLosses, WidgetField::Winrate],
                colors: $colors,
                fontFamily: FontFamily::Inter,
                size: WidgetSize::Md,
                align: TextAlign::Left,
                transparentBackground: true,
                locale: Locale::Es,
            ),
            TemplateSlug::Card => new WidgetConfigData(
                visibleFields: [WidgetField::Icon, WidgetField::RiotId, WidgetField::Emblem, WidgetField::Rank, WidgetField::Lp, WidgetField::WinsLosses, WidgetField::Winrate, WidgetField::Streak],
                colors: $colors,
                fontFamily: FontFamily::Montserrat,
                size: WidgetSize::Md,
                align: TextAlign::Left,
                transparentBackground: false,
                locale: Locale::Es,
            ),
            TemplateSlug::BadgeOnly => new WidgetConfigData(
                visibleFields: [WidgetField::Emblem, WidgetField::Lp],
                colors: $colors,
                fontFamily: FontFamily::BebasNeue,
                size: WidgetSize::Lg,
                align: TextAlign::Center,
                transparentBackground: true,
                locale: Locale::Es,
            ),
            TemplateSlug::Vertical => new WidgetConfigData(
                visibleFields: [WidgetField::Emblem, WidgetField::Rank, WidgetField::Lp, WidgetField::WinsLosses, WidgetField::Winrate, WidgetField::Streak, WidgetField::QueueLabel],
                colors: $colors,
                fontFamily: FontFamily::Poppins,
                size: WidgetSize::Md,
                align: TextAlign::Center,
                transparentBackground: true,
                locale: Locale::Es,
            ),
        };
    }

    public static function get(TemplateSlug $slug): TemplateSummaryData
    {
        [$name, $description] = match ($slug) {
            TemplateSlug::CompactLine => ['Línea compacta', 'Una sola línea: emblema, rango, LP y W/L. Ideal para la parte inferior de la escena.'],
            TemplateSlug::Card => ['Tarjeta', 'Tarjeta con ícono, Riot ID, rango, winrate y racha.'],
            TemplateSlug::BadgeOnly => ['Solo emblema', 'Emblema grande con LP debajo.'],
            TemplateSlug::Vertical => ['Vertical', 'Columna angosta para un lateral de la escena.'],
        };

        return new TemplateSummaryData(
            slug: $slug,
            name: $name,
            description: $description,
            version: 1,
            defaultConfig: self::defaultConfig($slug),
        );
    }

    /** @return list<TemplateSummaryData> */
    public static function all(): array
    {
        return array_map(fn (TemplateSlug $s) => self::get($s), TemplateSlug::cases());
    }
}
