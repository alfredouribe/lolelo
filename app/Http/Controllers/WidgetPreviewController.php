<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Players\ResolvePlayer;
use App\CustomCode\CompileCustomCode;
use App\CustomCode\HtmlPolicy;
use App\Data\CustomCode\CustomPreviewData;
use App\Data\CustomCode\CustomPreviewRequestData;
use App\Data\Enums\CustomPreviewSample;
use App\Data\Enums\CustomPreviewSource;
use App\Data\Enums\ErrorCode;
use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use App\Data\Riot\WidgetVariablesData;
use App\Data\Shared\ErrorData;
use App\Riot\Exceptions\NoSummonerOnPlatform;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Stats\CachedStats;
use App\Stats\StatsReader;
use App\Stats\VariablesBuilder;
use App\TemplateEngine\Diagnostic;
use App\TemplateEngine\TemplateEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /widgets/preview (widgets.preview, AC-007-07/08): the editor's live preview. Compiles and
 * sanitizes like a save (009), fills the template with example or real data and sanitizes the
 * result again, exactly as render.data would. Compile errors answer 200 with html null.
 */
final class WidgetPreviewController extends Controller
{
    public function __construct(
        private readonly CompileCustomCode $compiler,
        private readonly TemplateEngine $engine,
        private readonly HtmlPolicy $policy,
        private readonly VariablesBuilder $builder,
    ) {}

    public function __invoke(Request $request, ResolvePlayer $resolve, StatsReader $reader): JsonResponse
    {
        if (! config('custom_code.enabled')) {
            return $this->error(503, ErrorCode::CustomCodeDisabled, __('widgets.errors.custom_code_disabled'));
        }

        $data = CustomPreviewRequestData::validateAndCreate($request->all());

        if ($data->source === CustomPreviewSource::Player) {
            $variables = $this->playerVariables($data, $resolve, $reader);
            if ($variables instanceof JsonResponse) {
                return $variables;
            }
        } else {
            $variables = $this->sample($data->sample ?? CustomPreviewSample::Ranked, $data->queue ?? Queue::RankedSolo, $data->locale);
        }

        $compiled = $this->compiler->handle($data->html, $data->css);
        $diagnostics = array_map(fn (Diagnostic $d) => $d->toData(), $compiled->diagnostics);

        if (! $compiled->ok() || $compiled->template === null) {
            return response()->json(new CustomPreviewData(html: null, css: null, diagnostics: $diagnostics, variables: $variables));
        }

        $rendered = $this->engine->render($compiled->template, $variables, $data->locale, CarbonImmutable::now('UTC'));

        return response()->json(new CustomPreviewData(
            html: $this->policy->sanitize($rendered),
            css: $compiled->css,
            diagnostics: $diagnostics,
            variables: $variables,
        ));
    }

    /** The cached data of the player chosen in the form; the ranked example while it has none yet. */
    private function playerVariables(CustomPreviewRequestData $data, ResolvePlayer $resolve, StatsReader $reader): WidgetVariablesData|JsonResponse
    {
        $gameName = (string) $data->gameName;
        $tagLine = (string) $data->tagLine;
        $platform = $data->platform;
        $queue = $data->queue ?? Queue::RankedSolo;

        if ($platform === null) {
            return $this->sample(CustomPreviewSample::Ranked, $queue, $data->locale);
        }

        try {
            $player = $resolve->handle($gameName, $tagLine, $platform);
        } catch (NoSummonerOnPlatform) {
            return $this->error(404, ErrorCode::RiotAccountNotFound, __('riot.errors.no_summoner', ['platform' => __("riot.platforms.{$platform->value}")]));
        } catch (RiotNotFound) {
            return $this->error(404, ErrorCode::RiotAccountNotFound, __('riot.errors.not_found', ['riotId' => "{$gameName}#{$tagLine}"]));
        } catch (RiotRateLimited $e) {
            return $this->error(503, ErrorCode::RiotRateLimited, __('riot.errors.rate_limited', ['seconds' => $e->retryAfter]), $e->retryAfter);
        } catch (RiotUnavailable) {
            return $this->error(503, ErrorCode::RiotUnavailable, __('riot.errors.unavailable'));
        }

        return $reader->read($player, $queue, $data->locale)->variables
            ?? $this->sample(CustomPreviewSample::Ranked, $queue, $data->locale);
    }

    private function sample(CustomPreviewSample $sample, Queue $queue, Locale $locale): WidgetVariablesData
    {
        /** @var array<string, mixed> $stats */
        $stats = config("custom_code.preview_samples.{$sample->value}");

        return $this->builder->build(CachedStats::fromArray([
            ...$stats,
            'fresh_until' => PHP_INT_MAX,
            'synced_at' => now()->utc()->subMinutes(2)->format('Y-m-d\TH:i:s\Z'),
        ]), $queue, $locale);
    }

    private function error(int $status, ErrorCode $code, string $message, ?int $retryAfter = null): JsonResponse
    {
        return response()->json(new ErrorData($code, $message, $retryAfter), $status);
    }
}
