<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Concerns\NormalizesRiotId;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;

/**
 * Request for POST /widgets and PUT /widgets/{widget}.
 * The player is given by Riot ID + platform (CR-002) and resolved when saving:
 * errors gameName ← RIOT_ACCOUNT_NOT_FOUND, platform ← no summoner there, riot ← Riot down / rate limited.
 * Same Riot ID rules (and trimming / leading "#" stripping) as PlayerLookupQueryData.
 */
final class WidgetUpsertData extends Data
{
    use NormalizesRiotId;

    public function __construct(
        #[Min(1), Max(60)]
        public string $name,
        #[Min(3), Max(16)]
        public string $gameName,
        #[Regex('/^[\p{L}\p{N}]{2,5}$/u')]
        public string $tagLine,
        public Platform $platform,
        public TemplateSlug $templateSlug,
        public Queue $queue,
        public WidgetConfigData $config,
        public bool $isActive,
    ) {}
}
