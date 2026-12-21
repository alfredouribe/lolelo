<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\CustomCode\TemplateFilterDocData;
use App\Data\CustomCode\TemplateVariableDocData;

/** Variables and filters as the editor documents them (AC-008-10). Same source as the engine. */
final class Docs
{
    private const EXAMPLES = [
        'summoner_name' => 'Kaiser',
        'tag_line' => 'LAN',
        'riot_id' => 'Kaiser#LAN',
        'level' => '342',
        'icon_url' => 'https://ddragon.leagueoflegends.com/cdn/…/profileicon/4568.png',
        'tier' => 'PLATINUM',
        'division' => 'II',
        'lp' => '57',
        'rank_label' => 'Platino II',
        'emblem_url' => 'https://raw.communitydragon.org/…/platinum.svg',
        'wins' => '120',
        'losses' => '98',
        'games' => '218',
        'winrate' => '55',
        'queue_label' => 'Solo/Dúo',
        'streak' => '3',
        'streak_type' => 'win',
        'session_wins' => '4',
        'session_losses' => '2',
        'session_lp_delta' => '24',
        'updated_at' => '2026-11-15T18:30:00Z',
        'is_ranked' => 'true',
        'has_division' => 'true',
        'streak_win' => 'true',
        'streak_loss' => 'false',
        'has_session' => 'false',
    ];

    private const SIGNATURES = [
        'upper' => 'upper',
        'lower' => 'lower',
        'default' => 'default:"texto"',
        'number' => 'number',
        'percent' => 'percent:decimales?',
        'signed' => 'signed',
        'abs' => 'abs',
        'time_ago' => 'time_ago',
    ];

    /** @return list<TemplateVariableDocData> */
    public static function variables(?string $locale = null): array
    {
        return array_map(fn (string $name) => new TemplateVariableDocData(
            name: $name,
            type: Variables::type($name),
            nullable: Variables::nullable($name),
            description: __("template.variables.{$name}", [], $locale),
            example: self::EXAMPLES[$name],
        ), Variables::names());
    }

    /** @return list<TemplateFilterDocData> */
    public static function filters(?string $locale = null): array
    {
        return array_map(fn (string $name) => new TemplateFilterDocData(
            name: $name,
            signature: $locale === 'en' ? str_replace(['texto', 'decimales'], ['text', 'decimals'], self::SIGNATURES[$name]) : self::SIGNATURES[$name],
            description: __("template.filters.{$name}.description", [], $locale),
            example: __("template.filters.{$name}.example", [], $locale),
        ), Filters::names());
    }
}
