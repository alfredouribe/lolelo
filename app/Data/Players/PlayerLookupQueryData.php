<?php

declare(strict_types=1);

namespace App\Data\Players;

use App\Data\Concerns\NormalizesRiotId;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Data;

/**
 * Query for GET /players/lookup (players.lookup): the widget editor's player search + preview.
 * The backend trims both parts and strips a leading "#" from tagLine before validating.
 */
final class PlayerLookupQueryData extends Data
{
    use NormalizesRiotId;

    public function __construct(
        #[Min(3), Max(16)]
        public string $gameName,
        #[Regex('/^[\p{L}\p{N}]{2,5}$/u')]
        public string $tagLine,
        public Platform $platform,
        public Queue $queue,
        /** Labels language; defaults to the user's locale. */
        public ?Locale $locale = null,
    ) {}
}
