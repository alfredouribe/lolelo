<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Queue;
use App\Models\MatchResult;
use App\Models\Player;
use App\Riot\Contracts\RiotClient;
use App\Riot\Dto\LeagueEntryDto;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Stats\CachedStats;
use App\Stats\PlayerActivity;
use App\Stats\StatsCache;
use App\Stats\StreakCalculator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Refresh one player from Riot (AC-003-01/02/05..08). Unique per player for 120 s, so N widgets
 * or readers produce one sync. 429 → release with Retry-After; 5xx → retried with backoff and,
 * once exhausted, last_sync_error = RIOT_UNAVAILABLE; 404 → RIOT_ACCOUNT_NOT_FOUND, no retry.
 */
final class SyncPlayerJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public int $timeout = 60;

    public int $uniqueFor = 120;

    public function __construct(public readonly int $playerId) {}

    public function uniqueId(): string
    {
        return (string) $this->playerId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(RiotClient $riot, StatsCache $cache, PlayerActivity $activity): void
    {
        $player = Player::find($this->playerId);
        if ($player === null) {
            return;
        }

        try {
            $this->sync($player, $riot, $cache, $activity);
        } catch (RiotRateLimited $e) {
            $this->release($e->retryAfter);
        } catch (RiotNotFound) {
            $player->update(['last_sync_error' => ErrorCode::RiotAccountNotFound]);
        }
    }

    public function failed(?Throwable $e): void
    {
        Player::whereKey($this->playerId)->update(['last_sync_error' => ErrorCode::RiotUnavailable->value]);
    }

    private function sync(Player $player, RiotClient $riot, StatsCache $cache, PlayerActivity $activity): void
    {
        $summoner = $riot->summonerByPuuid($player->platform, $player->puuid);
        $account = $riot->accountByPuuid($player->region, $player->puuid);

        // BR-003-5: renamed players keep working.
        $player->fill([
            'game_name' => $account->gameName,
            'tag_line' => $account->tagLine,
            'profile_icon_id' => $summoner->profileIconId,
            'summoner_level' => $summoner->summonerLevel,
        ]);

        $entries = [];
        foreach ($riot->leagueEntriesByPuuid($player->platform, $player->puuid) as $entry) {
            $entries[$entry->queueType] = $entry;
        }

        $now = now();
        $freshUntil = $now->getTimestamp() + $activity->ttl($player);

        foreach (Queue::cases() as $queue) {
            $entry = $entries[$queue->value] ?? null;

            $this->snapshot($player, $queue, $entry, $now);
            $this->syncMatches($player, $queue, $riot);

            $cache->put($player, $queue, new CachedStats(
                freshUntil: $freshUntil,
                syncedAt: $now->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
                gameName: $account->gameName,
                tagLine: $account->tagLine,
                level: $summoner->summonerLevel,
                iconId: $summoner->profileIconId,
                tier: $entry?->tier,
                division: $entry?->rank,
                lp: $entry?->leaguePoints,
                wins: $entry->wins ?? 0,
                losses: $entry->losses ?? 0,
                streak: $this->streak($player, $queue),
            ));
        }

        $player->last_synced_at = $now;
        $player->last_sync_error = null;
        $player->save();
    }

    /** Insert a snapshot only if (tier, division, lp, wins, losses) changed (AC-003-02). */
    private function snapshot(Player $player, Queue $queue, ?LeagueEntryDto $entry, Carbon $now): void
    {
        $values = [
            'tier' => $entry?->tier,
            'division' => $entry?->rank !== '' ? $entry?->rank : null,
            'lp' => $entry->leaguePoints ?? 0,
            'wins' => $entry->wins ?? 0,
            'losses' => $entry->losses ?? 0,
        ];

        $last = $player->rankSnapshots()->where('queue', $queue->value)->latest('captured_at')->latest('id')->first();

        if ($last !== null
            && $last->tier?->value === $values['tier']
            && $last->division?->value === $values['division']
            && $last->lp === $values['lp']
            && $last->wins === $values['wins']
            && $last->losses === $values['losses']) {
            return;
        }

        $player->rankSnapshots()->create(['queue' => $queue, 'captured_at' => $now, ...$values]);
    }

    /** Only new matches are downloaded, at most match_details_per_sync per queue (AC-003-01). */
    private function syncMatches(Player $player, Queue $queue, RiotClient $riot): void
    {
        $lastPlayed = $player->matchResults()->where('queue', $queue->value)->max('played_at');
        $startTime = $lastPlayed !== null ? Carbon::parse((string) $lastPlayed)->getTimestamp() : null;

        $ids = $riot->matchIdsByPuuid($player->region, $player->puuid, $queue->queueId(), (int) config('riot.match_ids_count'), $startTime);
        if ($ids === []) {
            return;
        }

        $known = $player->matchResults()->whereIn('match_id', $ids)->pluck('match_id')->all();
        $new = array_slice(array_values(array_diff($ids, $known)), 0, (int) config('riot.match_details_per_sync'));

        foreach ($new as $matchId) {
            try {
                $match = $riot->match($player->region, $matchId);
            } catch (RiotNotFound) {
                continue;
            }

            $me = $match->participants[$player->puuid] ?? null;
            if ($me === null) {
                continue;
            }

            MatchResult::firstOrCreate(
                ['player_id' => $player->id, 'match_id' => $matchId],
                [
                    'queue' => $queue,
                    'win' => $me['win'],
                    'remake' => $match->remake,
                    'champion_id' => $me['championId'],
                    'played_at' => Carbon::createFromTimestampMs($match->gameEndTimestamp),
                ],
            );
        }
    }

    private function streak(Player $player, Queue $queue): int
    {
        return StreakCalculator::calculate(
            $player->matchResults()
                ->where('queue', $queue->value)
                ->orderByDesc('played_at')
                ->limit(30)
                ->get(['win', 'remake'])
                ->map(fn (MatchResult $m): array => ['win' => $m->win, 'remake' => $m->remake]),
        );
    }
}
