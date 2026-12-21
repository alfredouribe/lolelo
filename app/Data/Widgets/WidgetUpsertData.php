<?php

declare(strict_types=1);

namespace App\Data\Widgets;

use App\Data\Concerns\NormalizesRiotId;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\WidgetMode;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Attributes\Validation\RequiredUnless;
use Spatie\LaravelData\Data;

/**
 * Request for POST /widgets and PUT /widgets/{widget}.
 * The player is given by Riot ID + platform (CR-002) and resolved when saving:
 * errors gameName ← RIOT_ACCOUNT_NOT_FOUND, platform ← no summoner there, riot ← Riot down / rate limited.
 * Same Riot ID rules (and trimming / leading "#" stripping) as PlayerLookupQueryData.
 *
 * CR-004: mode = template needs templateSlug; mode = custom needs customHtml (customCss may be
 * empty). Compile errors come back as 422 on customHtml / customCss, one "L{line}:C{col} message"
 * per line.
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
        #[RequiredUnless('mode', 'custom')]
        public ?TemplateSlug $templateSlug,
        public Queue $queue,
        public WidgetConfigData $config,
        public bool $isActive,
        public WidgetMode $mode = WidgetMode::Template,
        #[RequiredIf('mode', 'custom'), Max(51200)]
        public ?string $customHtml = null,
        #[Max(51200)]
        public ?string $customCss = null,
    ) {}
}
