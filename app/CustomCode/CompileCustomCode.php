<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\Data\Enums\CodeSource;
use App\Data\Enums\DiagnosticSeverity;
use App\TemplateEngine\CompiledTemplate;
use App\TemplateEngine\Diagnostic;
use App\TemplateEngine\Scanner;
use App\TemplateEngine\TemplateEngine;
use App\TemplateEngine\TemplateSyntaxException;

/**
 * Save-time pipeline of custom code (AC-009-10): the engine (008) validates the template, the
 * template is sanitized with its markers swapped for sentinels, the markers come back and the
 * engine compiles the result. The CSS goes through CssSanitizer.
 *
 * The render only ever uses what this returns (C-SEC-5); the originals are kept for the editor.
 */
final class CompileCustomCode
{
    public const MAX_DOM_DEPTH = 32;

    public const MAX_DIAGNOSTICS = 50;

    public function __construct(
        private readonly TemplateEngine $engine = new TemplateEngine,
        private readonly HtmlPolicy $policy = new HtmlPolicy,
    ) {}

    public function handle(string $html, string $css): CompiledCustomCode
    {
        $sanitizedCss = (new CssSanitizer)->stylesheet($css);
        $cssDiagnostics = [...$this->engine->checkCss($css), ...$sanitizedCss->diagnostics];

        try {
            $this->engine->compile($html);
        } catch (TemplateSyntaxException $e) {
            return $this->result(null, null, null, [...$e->diagnostics, ...$cssDiagnostics]);
        }

        $sentinels = Sentinels::build($html, (new Scanner)->scan($html)['tokens']);
        $diagnostics = SanitizeReport::warnings($html, $sentinels, (new Scanner)->scan($sentinels->html)['elements']);

        $sanitized = $this->policy->sanitize($sentinels->html);

        foreach ($sentinels->missing($sanitized) as $marker) {
            $diagnostics[] = $marker['type'] === 'output'
                ? new Diagnostic('REMOVED_MARKER', $marker['line'], $marker['col'], ['name' => (string) $marker['var']], DiagnosticSeverity::Warning)
                : new Diagnostic('BLOCK_REMOVED', $marker['line'], $marker['col']);
        }

        $compiledHtml = $sentinels->restore($sanitized);
        $template = null;
        try {
            $template = $this->engine->compile($compiledHtml);
        } catch (TemplateSyntaxException) {
            // Only reachable if a block marker went away, which is already reported as an error.
            if (array_filter($diagnostics, fn (Diagnostic $d) => $d->code === 'BLOCK_REMOVED') === []) {
                $diagnostics[] = new Diagnostic('BLOCK_REMOVED', 1, 1);
            }
        }

        if (self::depth($sanitized) > self::MAX_DOM_DEPTH) {
            $diagnostics[] = new Diagnostic('TOO_DEEP_DOM', 1, 1, ['max' => self::MAX_DOM_DEPTH]);
        }

        return $this->result($compiledHtml, $sanitizedCss->css, $template, [...$diagnostics, ...$cssDiagnostics]);
    }

    /** Nesting depth of sanitizer output (every element closed, void ones written "<x />"). */
    public static function depth(string $html): int
    {
        preg_match_all('/<(\/?)[a-z][a-z0-9-]*\b[^>]*?(\/?)>/i', $html, $tags, PREG_SET_ORDER);
        $depth = 0;
        $max = 0;
        foreach ($tags as [, $closing, $selfClosing]) {
            if ($closing === '/') {
                $depth--;
            } elseif ($selfClosing !== '/') {
                $max = max($max, ++$depth);
            }
        }

        return $max;
    }

    /** @param list<Diagnostic> $diagnostics */
    private function result(?string $html, ?string $css, ?CompiledTemplate $template, array $diagnostics): CompiledCustomCode
    {
        usort($diagnostics, fn (Diagnostic $a, Diagnostic $b) => [$a->source === CodeSource::Css, $a->line, $a->column] <=> [$b->source === CodeSource::Css, $b->line, $b->column]);
        // Decided before the cap, so that a cut-off error still blocks the save.
        $hasErrors = array_filter($diagnostics, fn (Diagnostic $d) => $d->severity === DiagnosticSeverity::Error) !== [];
        $diagnostics = array_slice($diagnostics, 0, self::MAX_DIAGNOSTICS);

        return $hasErrors
            ? new CompiledCustomCode(null, null, null, $diagnostics)
            : new CompiledCustomCode($html, $css, $template, $diagnostics);
    }
}
