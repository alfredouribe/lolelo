<?php

declare(strict_types=1);

namespace App\Data\Riot;

use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use Spatie\LaravelData\Data;

/** Query for GET /riot-accounts/{riotAccount}/variables (riot-accounts.variables). */
final class VariablesPreviewQueryData extends Data
{
    public function __construct(
        public Queue $queue,
        /** Defaults to the user's locale. */
        public ?Locale $locale = null,
    ) {}
}
