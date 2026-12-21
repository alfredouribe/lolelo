<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\SyncPlayerJob;
use App\Models\Widget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

/**
 * POST /widgets/{widget}/sync (AC-003-10): forces a sync of the widget's player, still
 * deduplicated by SyncPlayerJob's uniqueness. Limit "widgets-sync": 1/min per PLAYER, applied
 * here (after the policy) because throttle middleware runs before route model binding.
 */
final class WidgetSyncController extends Controller
{
    public function __invoke(Widget $widget): RedirectResponse
    {
        Gate::authorize('manage', $widget);

        $key = "widgets-sync:{$widget->player_id}";

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return back()->with('error', __('widgets.flash.sync_throttled', ['seconds' => RateLimiter::availableIn($key)]));
        }

        RateLimiter::hit($key, 60);
        SyncPlayerJob::dispatch($widget->player_id);

        return back()->with('success', __('widgets.flash.syncing'));
    }
}
