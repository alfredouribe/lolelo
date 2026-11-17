<?php

declare(strict_types=1);

namespace App\Data\Shared;

use App\Data\Enums\Locale;
use Spatie\LaravelData\Data;

/**
 * Props shared with every Inertia page (HandleInertiaRequests::share).
 * Ziggy and the Inertia `errors` bag are added alongside and are not DTOs.
 */
final class SharedPropsData extends Data
{
    public function __construct(
        public string $appName,
        public Locale $locale,
        public AuthData $auth,
        public FlashData $flash,
        public bool $stubs,
    ) {}
}
