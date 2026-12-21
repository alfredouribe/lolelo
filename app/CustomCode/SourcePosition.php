<?php

declare(strict_types=1);

namespace App\CustomCode;

final class SourcePosition
{
    /**
     * 1-based line and column (in characters) of a byte offset, as the editor counts them.
     *
     * @return array{0: int, 1: int}
     */
    public static function of(string $source, int $offset): array
    {
        $before = substr($source, 0, max(0, $offset));
        $lineStart = strrpos($before, "\n");

        return [
            substr_count($before, "\n") + 1,
            mb_strlen($lineStart === false ? $before : substr($before, $lineStart + 1)) + 1,
        ];
    }
}
