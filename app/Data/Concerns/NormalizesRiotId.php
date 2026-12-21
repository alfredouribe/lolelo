<?php

declare(strict_types=1);

namespace App\Data\Concerns;

/**
 * Contract rule for every request carrying a Riot ID (PlayerLookupQueryData, WidgetUpsertData,
 * TryPreviewRequestData): trim both parts and strip a leading "#" from tagLine BEFORE validating.
 * Runs in laravel-data's pipeline (from() / validateAndCreate() / controller injection).
 */
trait NormalizesRiotId
{
    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        if (is_string($properties['gameName'] ?? null)) {
            $properties['gameName'] = trim($properties['gameName']);
        }

        if (is_string($properties['tagLine'] ?? null)) {
            $properties['tagLine'] = ltrim(trim($properties['tagLine']), '#');
        }

        return $properties;
    }
}
