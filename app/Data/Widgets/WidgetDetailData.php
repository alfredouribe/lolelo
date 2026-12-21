<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\WidgetMode;
use App\Data\Players\PlayerData;
use Spatie\LaravelData\Data;

final class WidgetDetailData extends Data
{
    public function __construct(
        /** UUID. */
        public string $id,
        public string $name,
        public WidgetMode $mode,
        public ?TemplateSlug $templateSlug,
        public PlayerData $player,
        public Queue $queue,
        public WidgetConfigData $config,
        /** The user's original code (CR-004), kept when switching back to a template. */
        public ?string $customHtml,
        public ?string $customCss,
        public int $codeRevision,
        public bool $isActive,
        public string $publicUrl,
        public string $createdAt,
        public string $updatedAt,
    ) {}
}
