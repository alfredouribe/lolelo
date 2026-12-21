<?php

declare(strict_types=1);

namespace App\Stats;

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use App\Data\Enums\WidgetStatus;
use App\Jobs\SyncPlayerJob;
use App\Models\Player;

/**
 * Read side of the stats cache (AC-003-04). Never waits for Riot (BR-003-3):
 * fresh → ok · expired → stale + sync · missing → pending + sync ·
 * missing after a failed sync → unavailable (AC-003-07/08).
 */
final class StatsReader
{
    public function __construct(
        private readonly StatsCache $cache,
        private readonly VariablesBuilder $builder,
    ) {}

    public function read(Player $player, Queue $queue, Locale $locale): StatsResult
    {
        $stats = $this->cache->get($player, $queue);

        if ($stats !== null) {
            if ($stats->isFresh(now()->getTimestamp())) {
                return new StatsResult(WidgetStatus::Ok, $this->builder->build($stats, $queue, $locale));
            }

            SyncPlayerJob::dispatch($player->id);

            return new StatsResult(WidgetStatus::Stale, $this->builder->build($stats, $queue, $locale));
        }

        if ($player->last_sync_error !== null) {
            if ($player->last_sync_error !== ErrorCode::RiotAccountNotFound) {
                SyncPlayerJob::dispatch($player->id);
            }

            return new StatsResult(WidgetStatus::Unavailable, null);
        }

        SyncPlayerJob::dispatch($player->id);

        return new StatsResult(WidgetStatus::Pending, null);
    }
}
