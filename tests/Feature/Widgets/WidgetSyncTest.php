<?php

declare(strict_types=1);

use App\Jobs\SyncPlayerJob;
use App\Models\User;
use App\Models\Widget;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    $this->user = User::factory()->create();
    Queue::fake();
});

it('queues a sync of the widget player (AC-003-10)', function (): void {
    $widget = Widget::factory()->for($this->user)->create();

    $this->actingAs($this->user)->from('/dashboard')->post("/widgets/{$widget->id}/sync")
        ->assertRedirect('/dashboard')
        ->assertSessionHas('success', 'Actualizando…');

    Queue::assertPushed(SyncPlayerJob::class, fn (SyncPlayerJob $job) => $job->playerId === $widget->player_id);
});

it('allows 1 sync per minute per player, across widgets', function (): void {
    $first = Widget::factory()->for($this->user)->create();
    $second = Widget::factory()->for($this->user)->for($first->player)->create();

    $this->actingAs($this->user)->post("/widgets/{$first->id}/sync")->assertSessionHas('success');
    $this->actingAs($this->user)->post("/widgets/{$second->id}/sync")
        ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'intenta de nuevo'));

    Queue::assertPushed(SyncPlayerJob::class, 1);

    // The rate limit is 60 s, but SyncPlayerJob stays unique for 120 s while queued.
    $this->travel(121)->seconds();
    $this->actingAs($this->user)->post("/widgets/{$second->id}/sync")->assertSessionHas('success');
    Queue::assertPushed(SyncPlayerJob::class, 2);
});
