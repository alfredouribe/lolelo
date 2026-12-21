<?php

declare(strict_types=1);

namespace App\CustomCode;

/**
 * The template with each {{ }} marker swapped for plain content the HTML sanitizer keeps as is,
 * so that it sanitizes ordinary HTML (009 plan, "Por qué centinelas"):
 *
 *  - text and attribute values: a word, "lv{nonce}x{n}x";
 *  - style values: a number, so that "width: {{ winrate }}%" is still a valid declaration;
 *  - img src: an allowed URL ending in the word.
 *
 * Comments ({{! }}) are dropped. After sanitizing, restore() puts the original markers back and
 * missing() tells which ones went away with the element or attribute that held them.
 */
final class Sentinels
{
    /**
     * @param  array<string, string>  $replacements  sentinel → original marker (longest first)
     * @param  list<array{0: int, 1: int, 2: int, 3: int}>  $map  [sentinel offset, sentinel length, original offset, original length]
     * @param  list<array{sentinel: string, line: int, col: int, type: string, var: string|null}>  $markers
     */
    private function __construct(
        public readonly string $html,
        private readonly array $replacements,
        private readonly array $map,
        public readonly array $markers,
    ) {}

    /**
     * @param  string  $source  a template the engine compiled without errors
     * @param  list<array<string, mixed>>  $tokens  the Scanner tokens of $source
     */
    public static function build(string $source, array $tokens): self
    {
        do {
            $nonce = (string) random_int(100000, 999999);
        } while (str_contains($source, $nonce));

        $markerTokens = array_values(array_filter($tokens, fn (array $token) => $token['type'] !== 'text'));
        $host = UrlPolicy::hosts()[0];

        $html = '';
        $replacements = [];
        $urls = [];
        $map = [];
        $markers = [];
        $pos = 0;
        $n = 0;

        while (($start = strpos($source, '{{', $pos)) !== false) {
            $end = strpos($source, '}}', $start + 2);
            if ($end === false) {
                break;
            }
            $raw = substr($source, $start, $end + 2 - $start);
            $html .= substr($source, $pos, $start - $pos);
            $pos = $end + 2;

            if (str_starts_with(trim(substr($raw, 2, -2)), '!')) {
                $sentinel = '';
            } else {
                $token = $markerTokens[$n] ?? ['type' => 'output', 'ctx' => 'text', 'line' => 1, 'col' => 1];
                $word = "lv{$nonce}x{$n}x";
                $sentinel = match ($token['ctx'] ?? 'text') {
                    'style' => $nonce.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                    'src' => "https://{$host}/{$word}",
                    default => $word,
                };
                if (($token['ctx'] ?? null) === 'src') {
                    $urls[$sentinel] = $raw;
                } else {
                    $replacements[$sentinel] = $raw;
                }
                $markers[] = [
                    'sentinel' => $sentinel,
                    'line' => (int) $token['line'],
                    'col' => (int) $token['col'],
                    'type' => (string) $token['type'],
                    'var' => isset($token['var']) ? (string) $token['var'] : null,
                ];
                $n++;
            }

            $map[] = [strlen($html), strlen($sentinel), $start, strlen($raw)];
            $html .= $sentinel;
        }
        $html .= substr($source, $pos);

        // URLs first: they contain the word of the same marker.
        return new self($html, $urls + $replacements, $map, $markers);
    }

    public function restore(string $sanitized): string
    {
        return strtr($sanitized, $this->replacements);
    }

    /** @return list<array{sentinel: string, line: int, col: int, type: string, var: string|null}> */
    public function missing(string $sanitized): array
    {
        return array_values(array_filter($this->markers, fn (array $marker) => ! str_contains($sanitized, $marker['sentinel'])));
    }

    /** Byte offset in the original template of a byte offset in $html. */
    public function originalOffset(int $offset): int
    {
        $delta = 0;
        foreach ($this->map as [$at, $length, $originalAt, $originalLength]) {
            if ($offset < $at) {
                break;
            }
            if ($offset < $at + $length) {
                return $originalAt;
            }
            $delta = ($originalAt + $originalLength) - ($at + $length);
        }

        return $offset + $delta;
    }
}
