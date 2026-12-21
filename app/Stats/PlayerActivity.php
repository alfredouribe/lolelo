<?php

declare(strict_types=1);

namespace App\Stats;

use App\Models\Player;

/**
 * "Is someone watching this player?" — decides the cache TTL (AC-003-03): any active widget of the
 * player viewed (widgets.last_viewed_at, set by the render data endpoint in 005) within
 * config('riot.active_window') seconds → ttl.active, otherwise ttl.idle.
 */
class PlayerActivity
{
    public function recentlyViewed(Player $player): bool
    {
        return $player->widgets()
            ->where('is_active', true)
            ->where('last_viewed_at', '>=', now()->subSeconds((int) config('riot.active_window')))
            ->exists();
    }

    public function ttl(Player $player): int
    {
        return (int) config($this->recentlyViewed($player) ? 'riot.ttl.active' : 'riot.ttl.idle');
    }
}
