<?php

declare(strict_types=1);

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Queue;
use App\Jobs\SyncPlayerJob;
use App\Models\Player;
use App\Models\User;
use App\Models\Widget;
use App\Stats\CachedStats;
use App\Stats\StatsCache;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue as QueueFacade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    QueueFacade::fake();
    cache()->forever('ddragon:version', '16.22.1');
    $this->widget = Widget::factory()->create();
});

function renderUrl(string $token, string $suffix = ''): string
{
    return 'http://render.lolelo.test/w/'.$token.$suffix;
}

function putRenderStats(Player $player, int $freshUntil): void
{
    app(StatsCache::class)->put($player, Queue::RankedSolo, CachedStats::fromArray([
        'fresh_until' => $freshUntil, 'synced_at' => '2026-12-20T12:00:00Z', 'game_name' => 'Kaiser', 'tag_line' => 'LAN',
        'tier' => 'GOLD', 'division' => 'I', 'lp' => 10, 'wins' => 1, 'losses' => 1, 'streak' => 1,
    ]));
}

/** @return array<string, mixed> */
function embeddedPayload(TestResponse $response): array
{
    preg_match('#<script id="widget-data" type="application/json">(.*?)</script>#s', (string) $response->getContent(), $m);

    return json_decode($m[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR);
}

// ------------------------------------------------------------------ render.show

it('embeds the first payload in render.show (AC-005-01)', function (): void {
    putRenderStats($this->widget->player, now()->getTimestamp() + 60);

    $response = $this->get(renderUrl($this->widget->public_token))
        ->assertOk()
        ->assertSee('<div id="widget"></div>', false)
        ->assertHeader('Cache-Control', 'no-store, private');

    $payload = embeddedPayload($response);
    expect($payload['status'])->toBe('ok')
        ->and($payload['templateSlug'])->toBe('compact-line')
        ->and($payload['variables']['rank_label'])->toBe('Oro I')
        ->and($payload['pollIntervalSeconds'])->toBe(45);
});

it('escapes the embedded JSON so it cannot close the script tag', function (): void {
    putRenderStats($this->widget->player, now()->getTimestamp() + 60);
    app(StatsCache::class)->put($this->widget->player, Queue::RankedSolo, CachedStats::fromArray([
        'fresh_until' => now()->getTimestamp() + 60, 'synced_at' => '2026-12-20T12:00:00Z', 'game_name' => '</script><b>x', 'tag_line' => 'LAN',
        'tier' => 'GOLD', 'division' => 'I', 'lp' => 10, 'wins' => 1, 'losses' => 1, 'streak' => 1,
    ]));

    $response = $this->get(renderUrl($this->widget->public_token))->assertOk();

    expect((string) $response->getContent())->not->toContain('</script><b>')
        ->and(embeddedPayload($response)['variables']['summoner_name'])->toBe('</script><b>x');
});

it('answers a transparent 404 without the bundle for unknown tokens (AC-005-06)', function (string $token): void {
    $response = $this->get(renderUrl($token))->assertNotFound();

    expect((string) $response->getContent())->not->toContain('<script');
})->with(['unknown' => [str_repeat('a', 32)], 'malformed' => ['../etc']]);

it('sends the security headers and no cookies (AC-005-11, BR-005-1)', function (): void {
    $response = $this->get(renderUrl($this->widget->public_token))->assertOk();

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->toContain("default-src 'none'")
        ->toContain("script-src 'self'")
        ->toContain("img-src 'self' https://ddragon.leagueoflegends.com https://raw.communitydragon.org")
        ->toContain('frame-ancestors *');
    $response->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    expect($response->headers->getCookies())->toBe([]);
});

// ------------------------------------------------------------------ render.data

it('returns the statuses from the stats cache (AC-005-03/04)', function (): void {
    $url = renderUrl($this->widget->public_token, '/data');

    $this->getJson($url)->assertOk()
        ->assertJson(['status' => 'pending', 'variables' => null, 'pollIntervalSeconds' => 5])
        ->assertHeader('Cache-Control', 'no-store, private');

    putRenderStats($this->widget->player, now()->getTimestamp() - 1);
    $this->getJson($url)->assertJson(['status' => 'stale', 'pollIntervalSeconds' => 45])
        ->assertJsonPath('variables.lp', 10);

    putRenderStats($this->widget->player, now()->getTimestamp() + 60);
    $this->getJson($url)->assertJson(['status' => 'ok', 'templateVersion' => 1]);
});

it('returns unavailable when the last sync failed and there is no cache', function (): void {
    $this->widget->player->update(['last_sync_error' => ErrorCode::RiotUnavailable]);

    $this->getJson(renderUrl($this->widget->public_token, '/data'))
        ->assertJson(['status' => 'unavailable', 'variables' => null, 'pollIntervalSeconds' => 45]);
});

it('returns disabled for a paused widget without syncing', function (): void {
    $widget = Widget::factory()->paused()->create();

    $this->getJson(renderUrl($widget->public_token, '/data'))
        ->assertJson(['status' => 'disabled', 'variables' => null, 'pollIntervalSeconds' => 300]);

    QueueFacade::assertNotPushed(SyncPlayerJob::class, fn (SyncPlayerJob $job) => $job->playerId === $widget->player_id);
});

it('answers WIDGET_NOT_FOUND for unknown tokens (AC-005-06)', function (): void {
    $this->getJson(renderUrl(str_repeat('b', 32), '/data'))
        ->assertNotFound()
        ->assertJson(['code' => 'WIDGET_NOT_FOUND']);
});

it('serves a warm widget without database queries (AC-005-03)', function (): void {
    putRenderStats($this->widget->player, now()->getTimestamp() + 60);
    $url = renderUrl($this->widget->public_token, '/data');
    $this->getJson($url)->assertOk(); // warms the token cache and the view throttle

    DB::enableQueryLog();
    $this->getJson($url)->assertJson(['status' => 'ok']);

    expect(DB::getQueryLog())->toBe([]);
});

it('exposes no private data (AC-005-08)', function (): void {
    putRenderStats($this->widget->player, now()->getTimestamp() + 60);
    $player = $this->widget->player;
    $owner = $this->widget->user;

    $html = (string) $this->get(renderUrl($this->widget->public_token))->getContent();
    $json = (string) $this->getJson(renderUrl($this->widget->public_token, '/data'))->getContent();

    foreach ([$html, $json] as $body) {
        expect($body)->not->toContain($player->puuid)
            ->not->toContain($this->widget->id)
            ->not->toContain($owner->email)
            ->not->toContain('user_id')
            ->not->toContain('"userId"')
            ->not->toContain('puuid')
            ->not->toContain('player_id');
    }
});

it('writes last_viewed_at at most once a minute (AC-005-09)', function (): void {
    $url = renderUrl($this->widget->public_token, '/data');
    $updatedAt = $this->widget->updated_at;

    $this->travelTo(now()->startOfMinute());
    $this->getJson($url);
    $first = $this->widget->fresh()->last_viewed_at;
    expect($first)->not->toBeNull();

    $this->travel(30)->seconds();
    $this->getJson($url);
    expect($this->widget->fresh()->last_viewed_at->equalTo($first))->toBeTrue();

    $this->travel(31)->seconds();
    $this->getJson($url);
    expect($this->widget->fresh()->last_viewed_at->greaterThan($first))->toBeTrue()
        ->and($this->widget->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
});

it('rate limits per IP and token (AC-005-15)', function (): void {
    $url = renderUrl($this->widget->public_token, '/data');
    RateLimiter::clear('render:127.0.0.1:'.$this->widget->public_token);

    for ($i = 0; $i < 30; $i++) {
        $this->getJson($url)->assertOk();
    }

    $this->getJson($url)->assertStatus(429)->assertJson(['code' => 'RATE_LIMITED']);
    $this->getJson(renderUrl(str_repeat('c', 32), '/data'))->assertNotFound(); // other token: own bucket
});

// ------------------------------------------------------------------ cache invalidation

it('reflects widget edits immediately (token cache dropped on save)', function (): void {
    $url = renderUrl($this->widget->public_token, '/data');
    $this->getJson($url)->assertJson(['status' => 'pending']);

    $this->widget->update(['is_active' => false]);

    $this->getJson($url)->assertJson(['status' => 'disabled']);
});

it('turns pending into unavailable when the player sync fails', function (): void {
    $url = renderUrl($this->widget->public_token, '/data');
    $this->getJson($url)->assertJson(['status' => 'pending']);

    $this->widget->player->update(['last_sync_error' => ErrorCode::RiotUnavailable]);

    $this->getJson($url)->assertJson(['status' => 'unavailable']);
});

it('answers 404 for a deleted widget', function (): void {
    $url = renderUrl($this->widget->public_token, '/data');
    $this->getJson($url)->assertOk();

    $this->widget->delete();

    $this->getJson($url)->assertNotFound();
});

// ------------------------------------------------------------------ domains

it('does not serve the main site on the render domain', function (): void {
    $this->get('http://render.lolelo.test/')->assertNotFound();

    expect($this->get('http://render.lolelo.test/dashboard')->headers->getCookies())->toBe([]);
});

it('does not serve widgets on the main domain', function (): void {
    $this->get('http://localhost/w/'.$this->widget->public_token)->assertNotFound();
});

// ------------------------------------------------------------------ widgets.token.regenerate

it('regenerates the public token and kills the old URL at once (AC-005-10)', function (): void {
    $owner = $this->widget->user;
    $old = $this->widget->public_token;
    $this->getJson(renderUrl($old, '/data'))->assertOk(); // cached

    $this->actingAs($owner)->from("http://localhost/widgets/{$this->widget->id}/edit")
        ->post("http://localhost/widgets/{$this->widget->id}/token")
        ->assertRedirect("http://localhost/widgets/{$this->widget->id}/edit")
        ->assertSessionHas('success', 'Nueva URL generada');

    $fresh = $this->widget->fresh();
    expect($fresh->public_token)->not->toBe($old)->toHaveLength(32)
        ->and($fresh->id)->toBe($this->widget->id)
        ->and($fresh->config->toJson())->toBe($this->widget->config->toJson());

    $this->getJson(renderUrl($old, '/data'))->assertNotFound();
    $this->getJson(renderUrl($fresh->public_token, '/data'))->assertOk();
});

it('hides other users widgets from token regeneration', function (): void {
    $this->actingAs(User::factory()->create())
        ->post("/widgets/{$this->widget->id}/token")
        ->assertNotFound();
});

// ------------------------------------------------------------------ brand flip (CR-008)

it('sends the site signature in render.show and render.data (CR-008)', function (): void {
    config(['app.name' => 'lolelo', 'app.url' => 'https://www.lolelo.gg', 'render.brand.every' => 300, 'render.brand.show' => 3]);
    $expected = ['name' => 'lolelo', 'host' => 'lolelo.gg', 'everySeconds' => 300, 'showSeconds' => 3];

    expect(embeddedPayload($this->get(renderUrl($this->widget->public_token)))['brand'])->toBe($expected);
    $this->getJson(renderUrl($this->widget->public_token, '/data'))->assertJsonPath('brand', $expected);
});

it('takes the brand timing from config, with floors (CR-008)', function (array $brand, int $every, int $show): void {
    config(['render.brand' => $brand]);

    $this->getJson(renderUrl($this->widget->public_token, '/data'))
        ->assertJsonPath('brand.everySeconds', $every)
        ->assertJsonPath('brand.showSeconds', $show);
})->with([
    'local test values' => [['every' => 30, 'show' => 10], 30, 10],
    'too small' => [['every' => 1, 'show' => 0], 10, 1],
]);

it('keeps the host when APP_URL has a port and no www (CR-008)', function (): void {
    config(['app.url' => 'http://127.0.0.1:8000']);

    $this->getJson(renderUrl($this->widget->public_token, '/data'))->assertJsonPath('brand.host', '127.0.0.1');
});
