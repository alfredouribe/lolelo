<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use Spatie\LaravelData\Data;

final class WidgetDetailData extends Data
{
    public function __construct(
        /** UUID. */
        public string $id,
        public string $name,
        public ?TemplateSlug $templateSlug,
        public int $riotAccountId,
        public Queue $queue,
        public WidgetConfigData $config,
        public bool $isActive,
        public string $publicUrl,
        public string $createdAt,
        public string $updatedAt,
    ) {}
}
