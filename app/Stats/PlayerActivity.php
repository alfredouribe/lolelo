<?php

declare(strict_types=1);

namespace App\Stats;

use App\Models\Player;

/**
 * "Is someone watching this player?" — decides the cache TTL (AC-003-03): a widget of the player
 * viewed within config('riot.active_window') seconds → ttl.active, otherwise ttl.idle.
 * widgets.last_viewed_at arrives with 004/005; until then every player counts as idle.
 */
class PlayerActivity
{
    public function recentlyViewed(Player $player): bool
    {
        return false;
    }

    public function ttl(Player $player): int
    {
        return (int) config($this->recentlyViewed($player) ? 'riot.ttl.active' : 'riot.ttl.idle');
    }
}
