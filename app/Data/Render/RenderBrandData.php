<?php

declare(strict_types=1);

namespace App\Data\Render;

use Spatie\LaravelData\Data;

/** Site signature for the brand flip of the public widget (CR-008). */
final class RenderBrandData extends Data
{
    public function __construct(
        /** APP_NAME, e.g. "lolelo". */
        public string $name,
        /** Host of APP_URL without scheme or "www.", e.g. "lolelo.gg". */
        public string $host,
        /** The flip happens every this many seconds, aligned to the clock (300 by default). */
        public int $everySeconds,
        /** Seconds the signature stays on screen (3 by default). */
        public int $showSeconds,
    ) {}

    public static function fromConfig(): self
    {
        $url = (string) config('app.url');
        $host = (string) (parse_url($url, PHP_URL_HOST) ?? $url);

        return new self(
            name: (string) config('app.name'),
            host: (string) preg_replace('/^www\./i', '', $host),
            everySeconds: max(10, (int) config('render.brand.every')),
            showSeconds: max(1, (int) config('render.brand.show')),
        );
    }
}
