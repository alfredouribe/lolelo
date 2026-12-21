<?php

declare(strict_types=1);

namespace App\TemplateEngine;

final class Suggest
{
    /** @param list<string> $candidates */
    public static function closest(string $name, array $candidates, int $maxDistance = 2): ?string
    {
        $best = null;
        $bestDistance = $maxDistance + 1;
        foreach ($candidates as $candidate) {
            $distance = levenshtein($name, $candidate);
            if ($distance < $bestDistance) {
                $best = $candidate;
                $bestDistance = $distance;
            }
        }

        return $best;
    }
}
