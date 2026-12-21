<?php

declare(strict_types=1);

namespace App\Data\Landing;

use App\Data\Concerns\NormalizesRiotId;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;

/** JSON body for POST /try/preview (try.preview). Same Riot ID rules as PlayerLookupQueryData. */
final class TryPreviewRequestData extends Data
{
    use NormalizesRiotId;

    public function __construct(
        #[Min(3), Max(16)]
        public string $gameName,
        #[Regex('/^[\p{L}\p{N}]{2,5}$/u')]
        public string $tagLine,
        public Platform $platform,
        public Queue $queue,
        public TemplateSlug $templateSlug,
    ) {}
}
