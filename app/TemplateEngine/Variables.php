<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\Enums\TemplateVariableType as Type;
use App\Data\Riot\WidgetVariablesData;
use BackedEnum;

/**
 * The template variable whitelist (008): every WidgetVariablesData key plus derived booleans.
 * A test keeps FIELDS in sync with the DTO's properties.
 */
final class Variables
{
    /** @var array<string, array{0: Type, 1: bool}> name => [type, nullable] */
    public const FIELDS = [
        'summoner_name' => [Type::String, false],
        'tag_line' => [Type::String, false],
        'riot_id' => [Type::String, false],
        'level' => [Type::Number, true],
        'icon_url' => [Type::Url, true],
        'tier' => [Type::String, true],
        'division' => [Type::String, true],
        'lp' => [Type::Number, true],
        'rank_label' => [Type::String, false],
        'emblem_url' => [Type::Url, true],
        'wins' => [Type::Number, false],
        'losses' => [Type::Number, false],
        'games' => [Type::Number, false],
        'winrate' => [Type::Number, true],
        'queue_label' => [Type::String, false],
        'streak' => [Type::Number, false],
        'streak_type' => [Type::String, true],
        'session_wins' => [Type::Number, true],
        'session_losses' => [Type::Number, true],
        'session_lp_delta' => [Type::Number, true],
        'updated_at' => [Type::Datetime, true],
    ];

    /** @var list<string> */
    public const DERIVED = ['is_ranked', 'has_division', 'streak_win', 'streak_loss', 'has_session'];

    /** Only these may fill a whole `src` attribute (AC-008-05). */
    public const URL_VARIABLES = ['icon_url', 'emblem_url'];

    public static function exists(string $name): bool
    {
        return isset(self::FIELDS[$name]) || in_array($name, self::DERIVED, true);
    }

    public static function type(string $name): Type
    {
        return self::FIELDS[$name][0] ?? Type::Boolean;
    }

    public static function nullable(string $name): bool
    {
        return self::FIELDS[$name][1] ?? false;
    }

    /** @return list<string> */
    public static function names(): array
    {
        return [...array_keys(self::FIELDS), ...self::DERIVED];
    }

    /**
     * Flat map name => scalar|null for the renderer, derived booleans included.
     *
     * @return array<string, string|int|float|bool|null>
     */
    public static function values(WidgetVariablesData $v): array
    {
        $values = [];
        foreach (array_keys(self::FIELDS) as $name) {
            $value = $v->{$name};
            $values[$name] = $value instanceof BackedEnum ? $value->value : $value;
        }

        $values['is_ranked'] = $v->tier !== null;
        $values['has_division'] = $v->division !== null;
        $values['streak_win'] = $v->streak_type?->value === 'win' && $v->streak !== 0;
        $values['streak_loss'] = $v->streak_type?->value === 'loss' && $v->streak !== 0;
        $values['has_session'] = $v->session_wins !== null;

        return $values;
    }

    /** null, false, 0, 0.0 and "" are false; everything else is true. */
    public static function truthy(mixed $value): bool
    {
        return ! ($value === null || $value === false || $value === 0 || $value === 0.0 || $value === '');
    }

    /** Closest known name within edit distance 2, for "did you mean". */
    public static function suggest(string $name): ?string
    {
        return Suggest::closest($name, self::names());
    }
}
