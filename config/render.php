<?php

declare(strict_types=1);

// specs/features/005-public-render (public widget on RENDER_DOMAIN).
return [
    // pollIntervalSeconds sent to the client (BR-005-2, contract WidgetRenderData).
    'poll' => ['normal' => 45, 'pending' => 5, 'disabled' => 300],

    // Token → widget snapshot cache, seconds (plan: WidgetRenderer). Invalidated on save/delete.
    'widget_cache_ttl' => 60,

    // widgets.last_viewed_at is written at most once per this many seconds (AC-005-09).
    'view_touch_seconds' => 60,

    // `render` limiter: requests per minute per IP + token (AC-005-15).
    'rate_per_minute' => 30,
];
