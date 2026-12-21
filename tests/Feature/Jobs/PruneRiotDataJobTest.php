<?php

declare(strict_types=1);

use App\Data\Enums\Queue;
use App\Jobs\PruneRiotDataJob;
use App\Models\MatchResult;
use App\Models\Player;
use App\Models\RankSnapshot;
use App\Models\Widget;
use Database\Seeders\TemplateSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('drops old snapshots but keeps the latest per player and queue (AC-003-15)', function (): void {
    $player = Player::factory()->create();
    $snap = fn (int $daysAgo, Queue $queue = Queue::RankedSolo) => RankSnapshot::create([
        'player_id' => $player->id, 'queue' => $queue, 'tier' => 'GOLD', 'division' => 'I',
        'lp' => $daysAgo, 'wins' => 1, 'losses' => 1, 'captured_at' => now()->subDays($daysAgo),
    ]);

    // Inserted chronologically, as SyncPlayerJob does.
    $old = $snap(200);
    $flexOld = $snap(150, Queue::RankedFlex);
    $latestOld = $snap(120);
    $recent = $snap(10, Queue::RankedFlex);

    (new PruneRiotDataJob)->handle();

    expect(RankSnapshot::pluck('id')->sort()->values()->all())
        ->toBe(collect([$latestOld->id, $recent->id])->sort()->values()->all())
        ->and(RankSnapshot::find($old->id))->toBeNull()
        ->and(RankSnapshot::find($flexOld->id))->toBeNull();
});

it('keeps only the newest N match results per player and queue', function (): void {
    config(['riot.match_results_per_queue' => 3]);
    $player = Player::factory()->create();
    $other = Player::factory()->create();

    foreach (range(1, 5) as $i) {
        MatchResult::create(['player_id' => $player->id, 'match_id' => "LA1_{$i}", 'queue' => Queue::RankedSolo, 'win' => true, 'remake' => false, 'played_at' => now()->subHours(10 - $i)]);
    }
    MatchResult::create(['player_id' => $player->id, 'match_id' => 'LA1_F', 'queue' => Queue::RankedFlex, 'win' => true, 'remake' => false, 'played_at' => now()->subYear()]);
    MatchResult::create(['player_id' => $other->id, 'match_id' => 'LA1_1', 'queue' => Queue::RankedSolo, 'win' => true, 'remake' => false, 'played_at' => now()->subYear()]);

    (new PruneRiotDataJob)->handle();

    expect($player->matchResults()->where('queue', 'RANKED_SOLO_5x5')->orderBy('match_id')->pluck('match_id')->all())->toBe(['LA1_3', 'LA1_4', 'LA1_5'])
        ->and($player->matchResults()->where('queue', 'RANKED_FLEX_SR')->count())->toBe(1)
        ->and($other->matchResults()->count())->toBe(1);
});

it('is scheduled daily', function (): void {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($e) => str_contains((string) $e->description, PruneRiotDataJob::class));

    expect($events)->toHaveCount(1);
});

it('deletes players no widget follows after 30 days without lookups', function (): void {
    $this->seed(TemplateSeeder::class);

    $oldOrphan = Player::factory()->create(['last_looked_up_at' => now()->subDays(31)]);
    $neverLooked = Player::factory()->create(['created_at' => now()->subDays(31)]);
    $recentOrphan = Player::factory()->create(['last_looked_up_at' => now()->subDays(5)]);
    $followed = Player::factory()->create(['last_looked_up_at' => now()->subDays(90)]);
    Widget::factory()->for($followed)->create();
    RankSnapshot::create(['player_id' => $oldOrphan->id, 'queue' => Queue::RankedSolo, 'tier' => 'GOLD', 'division' => 'I', 'lp' => 1, 'wins' => 1, 'losses' => 1, 'captured_at' => now()]);

    (new PruneRiotDataJob)->handle();

    expect(Player::pluck('id')->sort()->values()->all())->toBe([$recentOrphan->id, $followed->id])
        ->and(RankSnapshot::count())->toBe(0);
});
