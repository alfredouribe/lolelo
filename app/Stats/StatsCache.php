<?php

declare(strict_types=1);

namespace App\Stats;

use App\Data\Enums\Queue;
use App\Models\Player;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Stats cache per player and queue. Key: stats:{platform}:{puuid}:{queue} — platform is part of the
 * key because rank depends on it (players are unique by puuid+platform, data-model).
 * Logical freshness lives in the entry (fresh_until); the physical TTL keeps stale data for 24 h.
 */
final class StatsCache
{
    public function __construct(private readonly Cache $cache) {}

    public function get(Player $player, Queue $queue): ?CachedStats
    {
        $raw = $this->cache->get($this->key($player, $queue));

        return is_array($raw) ? CachedStats::fromArray($raw) : null;
    }

    public function put(Player $player, Queue $queue, CachedStats $stats): void
    {
        $this->cache->put($this->key($player, $queue), $stats->toArray(), (int) config('riot.stale_physical_ttl'));
    }

    public function forget(Player $player): void
    {
        foreach (Queue::cases() as $queue) {
            $this->cache->forget($this->key($player, $queue));
        }
    }

    public function key(Player $player, Queue $queue): string
    {
        return "stats:{$player->platform->value}:{$player->puuid}:{$queue->value}";
    }
}
