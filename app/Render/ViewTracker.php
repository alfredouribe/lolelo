<?php

declare(strict_types=1);

namespace App\Render;

use App\Models\Widget;
use Illuminate\Support\Facades\Cache;

/**
 * widgets.last_viewed_at, written at most once per `render.view_touch_seconds` per widget
 * (AC-005-09). It makes PlayerActivity pick the short stats TTL (AC-003-03). A query update:
 * it must not fire model events, which would drop the render cache.
 */
final class ViewTracker
{
    public function touch(string $widgetId): void
    {
        if (! Cache::add("render:viewed:{$widgetId}", 1, (int) config('render.view_touch_seconds'))) {
            return;
        }

        Widget::query()->whereKey($widgetId)->toBase()->update(['last_viewed_at' => now()]); // toBase: keeps updated_at
    }
}
