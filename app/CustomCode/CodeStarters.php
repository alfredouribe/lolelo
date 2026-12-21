<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\Data\CustomCode\CodeStarterData;
use App\Data\Enums\TemplateSlug;
use App\Models\Template;

/**
 * "Empezar desde template" (AC-007-09): the 4 system templates rewritten by hand in HTML/CSS for
 * the engine, in resources/templates/starters/{slug}.html|css. A copy to start from: changing a
 * system template does not change its starter.
 */
final class CodeStarters
{
    /**
     * @param  array<string, string>|null  $names  template names by slug; null reads them from the database
     * @return list<CodeStarterData>
     */
    public static function all(?array $names = null): array
    {
        $names ??= Template::query()->where('is_system', true)->pluck('name', 'slug')->all();
        $starters = [];

        foreach (TemplateSlug::cases() as $slug) {
            $starters[] = new CodeStarterData(
                slug: $slug,
                name: (string) ($names[$slug->value] ?? $slug->value),
                html: self::read($slug, 'html'),
                css: self::read($slug, 'css'),
            );
        }

        return $starters;
    }

    private static function read(TemplateSlug $slug, string $extension): string
    {
        return (string) file_get_contents(resource_path("templates/starters/{$slug->value}.{$extension}"));
    }
}
