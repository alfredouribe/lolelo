<?php

declare(strict_types=1);

use App\Models\Player;
use App\Models\Widget;
use App\Stats\PlayerActivity;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(TemplateSeeder::class));

it('uses the active TTL only while an active widget was viewed recently (AC-003-03)', function (?int $viewedSecondsAgo, bool $active, int $ttl): void {
    $player = Player::factory()->create();
    Widget::factory()->for($player)->create([
        'is_active' => $active,
        'last_viewed_at' => $viewedSecondsAgo === null ? null : now()->subSeconds($viewedSecondsAgo),
    ]);

    expect(app(PlayerActivity::class)->ttl($player))->toBe($ttl);
})->with([
    'viewed 1 min ago' => [60, true, 60],
    'viewed 10 min ago' => [600, true, 600],
    'never viewed' => [null, true, 600],
    'paused widget' => [60, false, 600],
]);
