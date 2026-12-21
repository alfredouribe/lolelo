<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\Enums\Locale;
use Carbon\CarbonImmutable;

/** AST + variables → HTML. Every value is escaped for its context (AC-008-01/03/09). */
final class Renderer
{
    /** Final form of a value written into a style attribute. Anything else becomes 0. */
    private const STYLE_NUMBER = '/^[+-]?\d+(\.\d+)?%?$/';

    /** @var list<string>|null */
    private ?array $imageHosts = null;

    /** @var array<string, string> escaped output per expression key, for the current render */
    private array $memo = [];

    /**
     * @param  list<array<string, mixed>>  $ast
     * @param  array<string, string|int|float|bool|null>  $values
     */
    public function render(array $ast, array $values, Locale $locale, CarbonImmutable $now): string
    {
        $this->memo = [];

        return $this->nodes($ast, $values, $locale, $now);
    }

    /**
     * @param  list<array<string, mixed>>  $ast
     * @param  array<string, string|int|float|bool|null>  $values
     */
    private function nodes(array $ast, array $values, Locale $locale, CarbonImmutable $now): string
    {
        $html = '';
        foreach ($ast as $node) {
            $html .= match ($node['t']) {
                'text' => $node['v'],
                'out' => $this->memo[$node['k']] ??= $this->output($node, $values, $locale, $now),
                'if' => $this->nodes(
                    Variables::truthy($values[$node['var']] ?? null) !== $node['neg'] ? $node['then'] : $node['else'],
                    $values,
                    $locale,
                    $now,
                ),
                default => '',
            };
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, string|int|float|bool|null>  $values
     */
    private function output(array $node, array $values, Locale $locale, CarbonImmutable $now): string
    {
        $value = $values[$node['var']] ?? null;
        foreach ($node['f'] as [$name, $arg]) {
            $value = Filters::apply($name, $value, $arg, $locale, $now);
        }
        $text = Filters::stringify($value);

        $text = match ($node['ctx']) {
            'style' => $this->styleNumber($text),
            'src' => $this->imageUrl($text),
            default => $text,
        };

        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    private function styleNumber(string $text): string
    {
        $text = str_replace("\u{2212}", '-', $text);

        return preg_match(self::STYLE_NUMBER, $text) ? $text : '0';
    }

    private function imageUrl(string $url): string
    {
        if (preg_match('/[\s"\'<>\\\\]/', $url)) {
            return '';
        }
        foreach ($this->imageHosts ??= config('custom_code.image_hosts') as $host) {
            if (str_starts_with($url, "https://{$host}/")) {
                return $url;
            }
        }

        return '';
    }
}
