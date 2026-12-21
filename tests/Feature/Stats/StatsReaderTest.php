<?php

declare(strict_types=1);

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use App\Data\Enums\WidgetStatus;
use App\Jobs\SyncPlayerJob;
use App\Models\Player;
use App\Stats\CachedStats;
use App\Stats\StatsCache;
use App\Stats\StatsReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue as QueueFacade;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    QueueFacade::fake();
    cache()->forever('ddragon:version', '16.22.1');
    $this->player = Player::factory()->create();
});

function cacheStats(Player $player, int $freshUntil): void
{
    app(StatsCache::class)->put($player, Queue::RankedSolo, CachedStats::fromArray([
        'fresh_until' => $freshUntil, 'synced_at' => '2026-12-20T12:00:00Z', 'game_name' => 'Kaiser', 'tag_line' => 'LAN',
        'tier' => 'GOLD', 'division' => 'I', 'lp' => 10, 'wins' => 1, 'losses' => 1, 'streak' => 1,
    ]));
}

it('returns ok without syncing when the entry is fresh', function (): void {
    cacheStats($this->player, now()->getTimestamp() + 60);

    $result = app(StatsReader::class)->read($this->player, Queue::RankedSolo, Locale::Es);

    expect($result->status)->toBe(WidgetStatus::Ok)->and($result->variables?->rank_label)->toBe('Oro I');
    QueueFacade::assertNothingPushed();
});

it('serves stale data and dispatches a sync', function (): void {
    cacheStats($this->player, now()->getTimestamp() - 1);

    $result = app(StatsReader::class)->read($this->player, Queue::RankedSolo, Locale::Es);

    expect($result->status)->toBe(WidgetStatus::Stale)->and($result->variables)->not->toBeNull();
    QueueFacade::assertPushed(SyncPlayerJob::class, fn (SyncPlayerJob $job) => $job->playerId === $this->player->id);
});

it('returns pending and dispatches when there is no entry', function (): void {
    $result = app(StatsReader::class)->read($this->player, Queue::RankedFlex, Locale::Es);

    expect($result->status)->toBe(WidgetStatus::Pending)->and($result->variables)->toBeNull();
    QueueFacade::assertPushed(SyncPlayerJob::class);
});

it('returns unavailable when the last sync failed and there is no cache', function (ErrorCode $error, bool $retries): void {
    $this->player->update(['last_sync_error' => $error]);

    $result = app(StatsReader::class)->read($this->player, Queue::RankedSolo, Locale::Es);

    expect($result->status)->toBe(WidgetStatus::Unavailable);
    $retries ? QueueFacade::assertPushed(SyncPlayerJob::class) : QueueFacade::assertNothingPushed();
})->with([
    'riot down → retry' => [ErrorCode::RiotUnavailable, true],
    'account gone → no retry' => [ErrorCode::RiotAccountNotFound, false],
]);

it('dispatches a single sync for many readers (AC-003-05)', function (): void {
    foreach (range(1, 5) as $_) {
        app(StatsReader::class)->read($this->player, Queue::RankedSolo, Locale::Es);
    }

    QueueFacade::assertPushedTimes(SyncPlayerJob::class, 1);
});
