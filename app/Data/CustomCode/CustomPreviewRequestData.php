<?php

declare(strict_types=1);

namespace App\Data\CustomCode;

use App\Data\Concerns\NormalizesRiotId;
use App\Data\Enums\CustomPreviewSample;
use App\Data\Enums\CustomPreviewSource;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;

/**
 * CR-004: JSON body of POST /widgets/preview (AC-007-07/08). `sample` with source = sample;
 * Riot ID + platform + queue with source = player (same rules as PlayerLookupQueryData).
 * The 50 KB limits are checked again in bytes by the engine (TOO_LARGE).
 */
final class CustomPreviewRequestData extends Data
{
    use NormalizesRiotId;

    public function __construct(
        #[Max(51200)]
        public string $html,
        #[Max(51200)]
        public string $css,
        public Locale $locale,
        public CustomPreviewSource $source,
        #[RequiredIf('source', 'sample')]
        public ?CustomPreviewSample $sample,
        #[RequiredIf('source', 'player'), Min(3), Max(16)]
        public ?string $gameName,
        #[RequiredIf('source', 'player'), Regex('/^[\p{L}\p{N}]{2,5}$/u')]
        public ?string $tagLine,
        #[RequiredIf('source', 'player')]
        public ?Platform $platform,
        #[RequiredIf('source', 'player')]
        public ?Queue $queue,
    ) {}
}
