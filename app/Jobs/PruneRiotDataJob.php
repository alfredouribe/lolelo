<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\MatchResult;
use App\Models\RankSnapshot;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Daily retention (AC-003-15): snapshots older than 90 days (always keeping the latest per
 * player+queue) and match_results beyond the newest 100 per player+queue.
 * Pruning players without widgets lands with 004, which creates the widgets table.
 */
final class PruneRiotDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function handle(): void
    {
        $this->pruneSnapshots();
        $this->pruneMatches();
    }

    private function pruneSnapshots(): void
    {
        // Snapshots are appended chronologically by SyncPlayerJob, so max(id) is the latest one.
        $latest = RankSnapshot::query()->selectRaw('max(id) as id')->groupBy('player_id', 'queue');

        RankSnapshot::query()
            ->where('captured_at', '<', now()->subDays((int) config('riot.snapshots_retention_days')))
            // Derived table: MySQL cannot select from the table it deletes from in a plain subquery.
            ->whereNotIn('id', fn ($q) => $q->fromSub($latest, 'latest')->select('id'))
            ->delete();
    }

    private function pruneMatches(): void
    {
        $keep = (int) config('riot.match_results_per_queue');

        $groups = MatchResult::query()
            ->select('player_id', 'queue', DB::raw('count(*) as total'))
            ->groupBy('player_id', 'queue')
            ->having('total', '>', $keep)
            ->get();

        foreach ($groups as $group) {
            $old = MatchResult::query()
                ->where('player_id', $group->player_id)
                ->where('queue', $group->getRawOriginal('queue'))
                ->orderByDesc('played_at')
                ->orderByDesc('id')
                ->skip($keep)
                ->take(PHP_INT_MAX)
                ->pluck('id');

            MatchResult::whereIn('id', $old)->delete();
        }
    }
}
