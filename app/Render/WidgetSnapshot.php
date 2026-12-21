<?php

declare(strict_types=1);

namespace App\Render;

use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Widgets\WidgetConfigData;
use App\Models\Player;
use App\Models\Widget;

/**
 * What render needs from a widget, its template and its player, cached by token so that a
 * warm render.data request touches only Redis (AC-005-03). Plain arrays: safe to serialize.
 */
final readonly class WidgetSnapshot
{
    /**
     * @param  array<string, mixed>  $config  WidgetConfigData as JSON-decoded array
     * @param  array<string, mixed>  $player  raw `players` attributes needed by StatsReader
     * @param  array<string, mixed>|null  $customAst  widgets.compiled_ast of a custom-code widget (CR-004)
     */
    public function __construct(
        public string $widgetId,
        public bool $isActive,
        public string $queue,
        public array $config,
        public ?string $templateSlug,
        public int $templateVersion,
        public array $player,
        public ?array $customAst = null,
        public ?string $customCss = null,
    ) {}

    public static function fromWidget(Widget $widget): self
    {
        $player = $widget->player;

        return new self(
            widgetId: $widget->id,
            isActive: $widget->is_active,
            queue: $widget->queue->value,
            config: json_decode($widget->config->toJson(), true),
            templateSlug: $widget->template?->slug,
            // A custom widget's version is its code revision: saving code reloads the Browser Source.
            templateVersion: $widget->template_id === null && $widget->compiled_ast !== null
                ? $widget->code_revision
                : ($widget->template->version ?? 1),
            player: [
                'id' => $player->id,
                'platform' => $player->getRawOriginal('platform'),
                'puuid' => $player->puuid,
                'last_sync_error' => $player->getRawOriginal('last_sync_error'),
            ],
            customAst: $widget->template_id === null ? $widget->compiled_ast : null,
            customCss: $widget->template_id === null ? $widget->compiled_css : null,
        );
    }

    public function isCustom(): bool
    {
        return $this->customAst !== null;
    }

    public function queue(): Queue
    {
        return Queue::from($this->queue);
    }

    public function config(): WidgetConfigData
    {
        return WidgetConfigData::from($this->config);
    }

    public function templateSlug(): ?TemplateSlug
    {
        return $this->templateSlug !== null ? TemplateSlug::tryFrom($this->templateSlug) : null;
    }

    /** An existing-row Player hydrated from the cached attributes (no query). */
    public function player(): Player
    {
        return (new Player)->newFromBuilder($this->player);
    }
}
