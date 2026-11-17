<?php

declare(strict_types=1);

namespace App\Data\Render;

use App\Data\Enums\TemplateSlug;
use App\Data\Enums\WidgetStatus;
use App\Data\Riot\WidgetVariablesData;
use App\Data\Widgets\WidgetConfigData;
use Spatie\LaravelData\Data;

/**
 * Public widget payload: embedded in render.show and returned by render.data.
 * MUST NOT contain user ids, PUUIDs, emails or internal ids (C-SEC-3).
 */
final class WidgetRenderData extends Data
{
    public function __construct(
        /** Null only for custom-code widgets (Phase 2). */
        public ?TemplateSlug $templateSlug,
        public int $templateVersion,
        public WidgetConfigData $config,
        public WidgetStatus $status,
        /** Null when status is pending or disabled. */
        public ?WidgetVariablesData $variables,
        /** 30..60 normally, 5 while pending, 300 when disabled. */
        public int $pollIntervalSeconds,
        public string $serverTime,
    ) {}
}
