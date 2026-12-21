<?php

declare(strict_types=1);

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\WidgetStatus;
use App\Jobs\SyncPlayerJob;
use App\Models\Player;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Stats\StatsCache;
use App\Stats\StatsReader;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-12-20 12:00:00');
    cache()->forever('ddragon:version', '16.22.1');

    $this->riot = fakeRiot()->seedPlayer('Kaiser', 'LAN', Platform::LA1, puuid: 'p1', level: 342, iconId: 4568);
    $this->riot->league('p1', Platform::LA1, [$this->riot->entry(Queue::RankedSolo, 'PLATINUM', 'II', 57, 120, 98)]);

    $t = now()->getTimestamp();
    $this->riot->addMatch(
        'p1',
        $this->riot->game('LA1_5', Queue::RankedSolo, 'p1', win: true, endedAt: $t - 600),
        $this->riot->game('LA1_4', Queue::RankedSolo, 'p1', win: true, endedAt: $t - 3000, remake: true),
        $this->riot->game('LA1_3', Queue::RankedSolo, 'p1', win: true, endedAt: $t - 6000),
        $this->riot->game('LA1_2', Queue::RankedSolo, 'p1', win: false, endedAt: $t - 9000),
        $this->riot->game('LA1_F', Queue::RankedFlex, 'p1', win: false, endedAt: $t - 1000),
    );

    $this->player = Player::factory()->create(['puuid' => 'p1', 'game_name' => 'Kaiser', 'tag_line' => 'LAN', 'platform' => Platform::LA1, 'region' => 'americas']);
});

afterEach(fn () => Carbon::setTestNow());

function runSync(Player $player): SyncPlayerJob
{
    $job = (new SyncPlayerJob($player->id))->withFakeQueueInteractions();
    app()->call([$job, 'handle']);

    return $job;
}

it('syncs summoner, ranks, matches and caches both queues (AC-003-01/02)', function (): void {
    runSync($this->player);

    $this->player->refresh();
    expect($this->player->summoner_level)->toBe(342)
        ->and($this->player->last_synced_at?->toIso8601String())->toBe(now()->toIso8601String())
        ->and($this->player->last_sync_error)->toBeNull()
        ->and($this->player->rankSnapshots()->count())->toBe(2) // solo ranked + flex unranked
        ->and($this->player->matchResults()->count())->toBe(5);

    $solo = app(StatsCache::class)->get($this->player, Queue::RankedSolo);
    expect($solo?->tier)->toBe('PLATINUM')
        ->and($solo?->lp)->toBe(57)
        ->and($solo?->streak)->toBe(2) // W, (remake), W, L
        ->and($solo?->freshUntil)->toBe(now()->getTimestamp() + 600); // idle TTL

    $flex = app(StatsCache::class)->get($this->player, Queue::RankedFlex);
    expect($flex?->tier)->toBeNull()->and($flex?->wins)->toBe(0)->and($flex?->streak)->toBe(-1);

    $read = app(StatsReader::class)->read($this->player, Queue::RankedSolo, Locale::Es);
    expect($read->status)->toBe(WidgetStatus::Ok)->and($read->variables?->rank_label)->toBe('Platino II');
});

it('inserts a snapshot only when the rank changed', function (): void {
    runSync($this->player);
    runSync($this->player);
    expect($this->player->rankSnapshots()->where('queue', Queue::RankedSolo->value)->count())->toBe(1);

    $this->riot->league('p1', Platform::LA1, [$this->riot->entry(Queue::RankedSolo, 'PLATINUM', 'II', 75, 121, 98)]);
    runSync($this->player);

    expect($this->player->rankSnapshots()->where('queue', Queue::RankedSolo->value)->orderByDesc('id')->value('lp'))->toBe(75)
        ->and($this->player->rankSnapshots()->where('queue', Queue::RankedSolo->value)->count())->toBe(2);
});

it('downloads only new match details', function (): void {
    runSync($this->player);
    $before = $this->riot->callCount('match');

    runSync($this->player);
    expect($this->riot->callCount('match'))->toBe($before);

    $this->riot->addMatch('p1', $this->riot->game('LA1_6', Queue::RankedSolo, 'p1', win: false, endedAt: now()->getTimestamp() - 60));
    runSync($this->player);

    expect($this->riot->callCount('match'))->toBe($before + 1)
        ->and(app(StatsCache::class)->get($this->player, Queue::RankedSolo)?->streak)->toBe(-1);
});

it('caps match details per sync', function (): void {
    config(['riot.match_details_per_sync' => 2]);

    runSync($this->player);

    expect($this->player->matchResults()->where('queue', Queue::RankedSolo->value)->count())->toBe(2);
});

it('follows renames (BR-003-5)', function (): void {
    $this->riot->rename('p1', 'KaiserNuevo', 'MX1');

    runSync($this->player);

    expect($this->player->refresh()->riot_id)->toBe('KaiserNuevo#MX1')
        ->and(app(StatsCache::class)->get($this->player, Queue::RankedSolo)?->gameName)->toBe('KaiserNuevo');
});

it('marks a vanished account without retrying (AC-003-08)', function (): void {
    $this->riot->failNext(new RiotNotFound('gone'), 'summonerByPuuid');

    $job = runSync($this->player);

    expect($this->player->refresh()->last_sync_error)->toBe(ErrorCode::RiotAccountNotFound);
    $job->assertNotReleased();
    $job->assertNotFailed();
});

it('releases the job with Retry-After on rate limits (AC-003-06)', function (): void {
    $this->riot->failNext(new RiotRateLimited(17), 'leagueEntriesByPuuid');

    $job = runSync($this->player);

    $job->assertReleased(delay: 17);
    expect($this->player->refresh()->last_sync_error)->toBeNull();
});

it('rethrows Riot outages for retries and records them once exhausted (AC-003-07)', function (): void {
    $this->riot->failNext(new RiotUnavailable('500'), 'summonerByPuuid');

    $job = new SyncPlayerJob($this->player->id);
    expect(fn () => app()->call([$job, 'handle']))->toThrow(RiotUnavailable::class)
        ->and($job->tries)->toBe(4)
        ->and($job->backoff())->toBe([10, 30, 60]);

    $job->failed(new RiotUnavailable('500'));
    expect($this->player->refresh()->last_sync_error)->toBe(ErrorCode::RiotUnavailable);
});

it('keeps serving the previous cache as stale when a later sync fails', function (): void {
    runSync($this->player);
    Carbon::setTestNow(now()->addMinutes(11));
    Illuminate\Support\Facades\Queue::fake();

    $read = app(StatsReader::class)->read($this->player, Queue::RankedSolo, Locale::Es);

    expect($read->status)->toBe(WidgetStatus::Stale)->and($read->variables?->lp)->toBe(57);
});

it('is unique per player for 120 s', function (): void {
    $job = new SyncPlayerJob($this->player->id);

    expect($job)->toBeInstanceOf(ShouldBeUnique::class)
        ->and($job->uniqueId())->toBe((string) $this->player->id)
        ->and($job->uniqueFor)->toBe(120);
});
