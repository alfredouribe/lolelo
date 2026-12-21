<?php

declare(strict_types=1);

namespace App\CustomCode;

use App\Data\Enums\Locale;
use App\Data\Riot\WidgetVariablesData;
use App\TemplateEngine\CompiledTemplate;
use App\TemplateEngine\TemplateEngine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * render.data for a custom widget (AC-009-11): the engine fills the compiled template and the
 * result goes through the HTML sanitizer again, as defence in depth.
 *
 * Rendering takes about a millisecond; sanitizing is what costs, so its output is cached. The key
 * holds the hash of the rendered HTML rather than of the variables: "hace 3 min" changes with
 * the clock while the variables stay the same.
 */
final class CustomRenderCache
{
    public const TTL_SECONDS = 3600;

    public function __construct(
        private readonly TemplateEngine $engine = new TemplateEngine,
        private readonly HtmlPolicy $policy = new HtmlPolicy,
    ) {}

    /** @param array<string, mixed> $compiledAst widgets.compiled_ast */
    public function html(string $widgetId, int $revision, array $compiledAst, WidgetVariablesData $variables, Locale $locale, CarbonImmutable $serverTime): string
    {
        try {
            $template = CompiledTemplate::fromArray($compiledAst);
        } catch (InvalidArgumentException) {
            return ''; // stored with an older AST format: shown empty until the next save
        }

        $rendered = $this->engine->render($template, $variables, $locale, $serverTime);

        return Cache::remember(
            "render:custom:{$widgetId}:{$revision}:".sha1($rendered),
            self::TTL_SECONDS,
            fn () => $this->policy->sanitize($rendered),
        );
    }
}
