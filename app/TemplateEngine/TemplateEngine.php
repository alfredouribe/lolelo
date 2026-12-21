<?php

declare(strict_types=1);

namespace App\TemplateEngine;

use App\Data\Enums\CodeSource;
use App\Data\Enums\Locale;
use App\Data\Riot\WidgetVariablesData;
use Carbon\CarbonImmutable;

/**
 * Entry point of the template engine (spec 008). One implementation, in PHP: the editor preview
 * and the public render both call it, so they cannot disagree.
 */
final class TemplateEngine
{
    public function __construct(private readonly Renderer $renderer = new Renderer) {}

    /** @throws TemplateSyntaxException */
    public function compile(string $html): CompiledTemplate
    {
        if (strlen($html) > (int) config('custom_code.max_html_bytes')) {
            throw new TemplateSyntaxException([new Diagnostic('TOO_LARGE', 1, 1, ['max' => (int) config('custom_code.max_html_bytes') / 1024])]);
        }

        $scanned = (new Scanner)->scan($html);
        $parsed = (new Parser)->parse($scanned['tokens']);
        $diagnostics = [...$scanned['diagnostics'], ...$parsed['diagnostics']];

        if ($diagnostics !== []) {
            usort($diagnostics, fn (Diagnostic $a, Diagnostic $b) => [$a->line, $a->column] <=> [$b->line, $b->column]);

            throw new TemplateSyntaxException($diagnostics);
        }

        return new CompiledTemplate($parsed['ast']);
    }

    /**
     * The CSS takes no variables (AC-008-06): one error per "{{" found.
     *
     * @return list<Diagnostic>
     */
    public function checkCss(string $css): array
    {
        $diagnostics = [];
        foreach (preg_split('/\R/', $css) ?: [] as $index => $line) {
            $offset = 0;
            while (($pos = mb_strpos($line, '{{', $offset)) !== false) {
                $diagnostics[] = new Diagnostic('VARIABLE_NOT_ALLOWED_HERE', $index + 1, $pos + 1, ['reason' => 'css'], source: CodeSource::Css);
                $offset = $pos + 2;
            }
        }

        return $diagnostics;
    }

    public function render(CompiledTemplate $template, WidgetVariablesData $variables, Locale $locale, CarbonImmutable $serverTime): string
    {
        return $this->renderer->render($template->ast, Variables::values($variables), $locale, $serverTime);
    }
}
