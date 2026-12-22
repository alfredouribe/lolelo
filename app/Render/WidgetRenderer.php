<?php

declare(strict_types=1);

namespace App\Render;

use App\CustomCode\CustomRenderCache;
use App\Data\Enums\WidgetStatus;
use App\Data\Render\RenderBrandData;
use App\Data\Render\WidgetRenderData;
use App\Models\Widget;
use App\Stats\StatsReader;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Token → WidgetRenderData (005 plan). Reads stats through StatsReader, which never waits for
 * Riot (C-PERF-3). The widget lookup is cached per token and dropped when the widget, or the
 * sync error of its player, changes (see Widget / Player booted()).
 */
final class WidgetRenderer
{
    public function __construct(
        private readonly StatsReader $stats,
        private readonly CustomRenderCache $custom = new CustomRenderCache,
    ) {}

    public static function cacheKey(string $token): string
    {
        return "render:widget:{$token}";
    }

    public static function forget(string $token): void
    {
        Cache::forget(self::cacheKey($token));
    }

    public function snapshot(string $token): ?WidgetSnapshot
    {
        if (preg_match('/^[A-Za-z0-9]{32}$/', $token) !== 1) {
            return null;
        }

        $key = self::cacheKey($token);
        $cached = Cache::get($key);

        if ($cached instanceof WidgetSnapshot) {
            return $cached;
        }

        $widget = Widget::query()->with(['player', 'template'])->where('public_token', $token)->first();

        if ($widget === null) {
            return null;
        }

        $snapshot = WidgetSnapshot::fromWidget($widget);
        Cache::put($key, $snapshot, (int) config('render.widget_cache_ttl'));

        return $snapshot;
    }

    public function forToken(string $token): ?WidgetRenderData
    {
        $snapshot = $this->snapshot($token);

        return $snapshot !== null ? $this->render($snapshot) : null;
    }

    /** @param bool $withCss render.show only: the CSS of a custom widget is not polled (contract). */
    public function render(WidgetSnapshot $snapshot, bool $withCss = false): WidgetRenderData
    {
        $config = $snapshot->config();
        $serverTime = CarbonImmutable::now('UTC');

        // The kill switch (AC-007-02) shows custom widgets as disabled.
        if (! $snapshot->isActive || ($snapshot->isCustom() && ! config('custom_code.enabled'))) {
            $status = WidgetStatus::Disabled;
            $variables = null;
        } else {
            $result = $this->stats->read($snapshot->player(), $snapshot->queue(), $config->locale);
            $status = $result->status;
            $variables = $result->variables;
        }

        $customHtml = null;
        if ($snapshot->isCustom() && $variables !== null && $snapshot->customAst !== null) {
            $customHtml = $this->custom->html($snapshot->widgetId, $snapshot->templateVersion, $snapshot->customAst, $variables, $config->locale, $serverTime);
        }

        $poll = config('render.poll');

        return new WidgetRenderData(
            templateSlug: $snapshot->templateSlug(),
            templateVersion: $snapshot->templateVersion,
            config: $config,
            status: $status,
            variables: $variables,
            pollIntervalSeconds: (int) match ($status) {
                WidgetStatus::Pending => $poll['pending'],
                WidgetStatus::Disabled => $poll['disabled'],
                default => $poll['normal'],
            },
            serverTime: $serverTime->format('Y-m-d\TH:i:s\Z'),
            brand: RenderBrandData::fromConfig(),
            customHtml: $customHtml,
            customCss: $snapshot->isCustom() && $withCss ? ($snapshot->customCss ?? '') : null,
            customHash: $customHtml !== null ? sha1($customHtml) : null,
        );
    }
}
