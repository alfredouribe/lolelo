<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Request for POST /widgets and PUT /widgets/{widget}.
 * Ownership of riotAccountId is enforced by the controller (error key: riotAccountId).
 */
final class WidgetUpsertData extends Data
{
    public function __construct(
        #[Min(1), Max(60)]
        public string $name,
        public int $riotAccountId,
        public TemplateSlug $templateSlug,
        public Queue $queue,
        public WidgetConfigData $config,
        public bool $isActive,
    ) {}
}
