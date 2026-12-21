<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\Enums\Locale;
use App\Data\Enums\TemplateVariableType as Type;
use Carbon\CarbonImmutable;

/**
 * The closed filter list of 008. Each filter declares the input types it accepts, its output type
 * and its argument, so the parser can reject `{{ tier | percent }}` at compile time.
 */
final class Filters
{
    public const ARG_NONE = 'none';

    public const ARG_OPTIONAL_INT = 'optional_int';

    public const ARG_REQUIRED = 'required';

    /** @var array<string, array{in: list<Type>|null, out: Type|null, arg: string}> null in = any type; null out = same as input */
    public const DEFINITIONS = [
        'upper' => ['in' => [Type::String], 'out' => Type::String, 'arg' => self::ARG_NONE],
        'lower' => ['in' => [Type::String], 'out' => Type::String, 'arg' => self::ARG_NONE],
        'default' => ['in' => null, 'out' => null, 'arg' => self::ARG_REQUIRED],
        'number' => ['in' => [Type::Number], 'out' => Type::String, 'arg' => self::ARG_NONE],
        'percent' => ['in' => [Type::Number], 'out' => Type::String, 'arg' => self::ARG_OPTIONAL_INT],
        'signed' => ['in' => [Type::Number], 'out' => Type::String, 'arg' => self::ARG_NONE],
        'abs' => ['in' => [Type::Number], 'out' => Type::Number, 'arg' => self::ARG_NONE],
        'time_ago' => ['in' => [Type::Datetime], 'out' => Type::String, 'arg' => self::ARG_NONE],
    ];

    /** Filters whose output is still a CSS-safe number (`style` attribute, AC-008-05). */
    public const STYLE_SAFE = ['abs', 'signed', 'percent', 'default'];

    private const MINUS = "\u{2212}";

    private const THOUSANDS = ['es' => "\u{00A0}", 'en' => ','];

    public static function exists(string $name): bool
    {
        return isset(self::DEFINITIONS[$name]);
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    /** Output type of `$name` applied to `$in` (with its argument), or null when the input type is not accepted. */
    public static function outputType(string $name, Type $in, string|int|float|null $arg): ?Type
    {
        $def = self::DEFINITIONS[$name];
        if ($def['in'] !== null && ! in_array($in, $def['in'], true)) {
            return null;
        }
        if ($name === 'default') {
            // A numeric fallback keeps a number a number; text turns it into text.
            return $in === Type::Number && is_numeric($arg) ? Type::Number : ($in === Type::Number ? Type::String : $in);
        }

        return $def['out'] ?? $in;
    }

    public static function apply(
        string $name,
        string|int|float|bool|null $value,
        string|int|float|null $arg,
        Locale $locale,
        CarbonImmutable $now,
    ): string|int|float|bool|null {
        if ($name === 'default') {
            return $value === null || $value === '' ? $arg : $value;
        }
        if ($value === null) {
            return null;
        }

        return match ($name) {
            'upper' => mb_strtoupper((string) $value),
            'lower' => mb_strtolower((string) $value),
            'number' => self::number(self::num($value), $locale),
            'percent' => number_format(self::num($value), (int) ($arg ?? 0), '.', '').'%',
            'signed' => self::signed(self::num($value)),
            'abs' => is_int($value) ? abs($value) : abs(self::num($value)),
            'time_ago' => self::timeAgo((string) $value, $locale, $now),
            default => $value,
        };
    }

    /** Plain text form of a scalar: floats without trailing zeros, booleans as true/false. */
    public static function stringify(string|int|float|bool|null $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_float($value) => self::trimFloat($value),
            default => (string) $value,
        };
    }

    private static function num(string|int|float|bool $value): float|int
    {
        return is_int($value) || is_float($value) ? $value : (float) $value;
    }

    private static function number(float|int $value, Locale $locale): string
    {
        $decimals = is_float($value) && floor($value) !== $value ? 1 : 0;

        return number_format($value, $decimals, '.', self::THOUSANDS[$locale->value]);
    }

    private static function signed(float|int $value): string
    {
        $text = self::trimFloat(abs((float) $value));

        return match (true) {
            $value > 0 => '+'.$text,
            $value < 0 => self::MINUS.$text,
            default => '0',
        };
    }

    private static function trimFloat(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }

    /** @var array<string, string> memo of translated "time ago" phrases */
    private static array $phrases = [];

    private static function timeAgo(string $iso, Locale $locale, CarbonImmutable $now): ?string
    {
        $at = strtotime($iso);
        if ($at === false) {
            return null;
        }
        $seconds = max(0, $now->getTimestamp() - $at);

        [$key, $n] = match (true) {
            $seconds < 60 => ['just_now', 0],
            $seconds < 3600 => ['minutes', intdiv($seconds, 60)],
            $seconds < 86400 => ['hours', intdiv($seconds, 3600)],
            default => ['days', intdiv($seconds, 86400)],
        };

        return self::$phrases["{$locale->value}.{$key}.{$n}"] ??= __("template.time_ago.{$key}", ['n' => $n], $locale->value);
    }
}
