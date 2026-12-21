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
 * The system templates (feature 004; four more in CR-005, six in CR-006). These defaults are also the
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
            // CR-005 / CR-006: themed panels share one field set (the frame is the design).
            TemplateSlug::Neon => self::themed(FontFamily::Inter, new WidgetColorsData(text: '#E0F2FE', accent: '#22D3EE', background: '#0B1020E6', win: '#4ADE80', loss: '#F472B6')),
            TemplateSlug::Esports => self::themed(FontFamily::Montserrat, new WidgetColorsData(text: '#F5F5F5', accent: '#C8AA6E', background: '#16181DF0', win: '#3FB950', loss: '#F85149')),
            TemplateSlug::Glass => self::themed(FontFamily::Poppins, new WidgetColorsData(text: '#F5F3FF', accent: '#A78BFA', background: '#1E1B4BCC', win: '#4ADE80', loss: '#FB7185')),
            TemplateSlug::Split => self::themed(FontFamily::Inter, new WidgetColorsData(text: '#F5F5F5', accent: '#C8AA6E', background: '#0F1520E6', win: '#3FB950', loss: '#F85149')),
            TemplateSlug::Clockwork => self::themed(FontFamily::Montserrat, new WidgetColorsData(text: '#F0E6D2', accent: '#38BDF8', background: '#14161CF0', win: '#4ADE80', loss: '#F87171')),
            TemplateSlug::Abyss => self::themed(FontFamily::Inter, new WidgetColorsData(text: '#F3E8FF', accent: '#A855F7', background: '#0E0A1AF0', win: '#4ADE80', loss: '#F43F5E')),
            TemplateSlug::Stripes => self::themed(FontFamily::BebasNeue, new WidgetColorsData(text: '#E9E5FF', accent: '#F59E0B', background: '#0F1220F0', win: '#4ADE80', loss: '#F87171')),
            TemplateSlug::Forge => self::themed(FontFamily::Montserrat, new WidgetColorsData(text: '#FDE8D7', accent: '#F97316', background: '#1A1412F0', win: '#86EFAC', loss: '#F87171')),
            TemplateSlug::Circuit => self::themed(FontFamily::Inter, new WidgetColorsData(text: '#F5F5F5', accent: '#EF4444', background: '#0D0A0FF0', win: '#4ADE80', loss: '#F87171')),
            TemplateSlug::Spectral => self::themed(FontFamily::Poppins, new WidgetColorsData(text: '#E6FFFA', accent: '#2DD4BF', background: '#08141AF0', win: '#5EEAD4', loss: '#FB7185')),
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

    private static function themed(FontFamily $font, WidgetColorsData $colors): WidgetConfigData
    {
        return new WidgetConfigData(
            visibleFields: [WidgetField::Icon, WidgetField::RiotId, WidgetField::Emblem, WidgetField::Rank, WidgetField::Lp, WidgetField::WinsLosses, WidgetField::Streak],
            colors: $colors,
            fontFamily: $font,
            size: WidgetSize::Md,
            align: TextAlign::Left,
            transparentBackground: false,
            locale: Locale::Es,
        );
    }

    public static function get(TemplateSlug $slug): TemplateSummaryData
    {
        [$name, $description] = match ($slug) {
            TemplateSlug::CompactLine => ['Línea compacta', 'Una sola línea: emblema, rango, LP y W/L. Ideal para la parte inferior de la escena.'],
            TemplateSlug::Card => ['Tarjeta', 'Tarjeta con ícono, Riot ID, rango, winrate y racha.'],
            TemplateSlug::BadgeOnly => ['Solo emblema', 'Emblema grande con LP debajo.'],
            TemplateSlug::Vertical => ['Vertical', 'Columna angosta para un lateral de la escena.'],
            TemplateSlug::Neon => ['Neón', 'Marco neón con esquinas cortadas, ícono hexagonal y chips de rango, LP y W/L.'],
            TemplateSlug::Esports => ['Esports', 'Barra metálica con borde dorado, escudo para el ícono y nombre en grande.'],
            TemplateSlug::Glass => ['Cristal', 'Tarjeta de vidrio con degradado, ícono redondeado y resumen en una línea.'],
            TemplateSlug::Clockwork => ['Engranajes', 'Marco de latón con engranajes, remaches y gemas que brillan con tu acento.'],
            TemplateSlug::Abyss => ['Abismo', 'Panel con púas violetas en dos capas y un remolino en la esquina.'],
            TemplateSlug::Stripes => ['Franjas', 'Panel inclinado con barras sesgadas arriba y abajo, estilo transmisión.'],
            TemplateSlug::Forge => ['Forja', 'Bloques de piedra con runas talladas y brasas en la base.'],
            TemplateSlug::Circuit => ['Circuito', 'Doble marco rojo con esquinas cortadas y pestaña con la cola.'],
            TemplateSlug::Spectral => ['Espectral', 'Niebla verde agua, una cadena colgando y torres a contraluz.'],
            TemplateSlug::Split => ['Modular', 'Piezas separadas: ícono redondo, bloque de nombre, rango y LP, y bloque de W/L.'],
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
