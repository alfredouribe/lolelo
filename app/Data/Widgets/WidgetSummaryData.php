<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Riot\RiotAccountSummaryData;
use Spatie\LaravelData\Data;

final class WidgetSummaryData extends Data
{
    public function __construct(
        /** UUID. */
        public string $id,
        public string $name,
        public ?TemplateSlug $templateSlug,
        public ?string $templateName,
        public RiotAccountSummaryData $riotAccount,
        public Queue $queue,
        public bool $isActive,
        /** https://render.[domain]/w/{public_token} */
        public string $publicUrl,
        public ?string $lastViewedAt,
        public string $updatedAt,
    ) {}
}
