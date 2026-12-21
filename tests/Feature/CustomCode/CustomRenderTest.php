<?php

declare(strict_types=1);

use App\Data\Enums\Queue;
use App\Models\Player;
use App\Models\Widget;
use App\Stats\CachedStats;
use App\Stats\StatsCache;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue as QueueFacade;
use Illuminate\Testing\TestResponse;

/* A custom-code widget in render.show / render.data (009, AC-009-10/11, contract CR-004). */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    QueueFacade::fake();
    cache()->forever('ddragon:version', '16.22.1');
});

function customRenderUrl(string $token, string $suffix = ''): string
{
    return 'http://render.lolelo.test/w/'.$token.$suffix;
}

function putCustomStats(Player $player, int $lp = 10): void
{
    app(StatsCache::class)->put($player, Queue::RankedSolo, CachedStats::fromArray([
        'fresh_until' => now()->getTimestamp() + 60, 'synced_at' => '2026-12-20T12:00:00Z', 'game_name' => 'Kaiser', 'tag_line' => 'LAN',
        'tier' => 'GOLD', 'division' => 'I', 'lp' => $lp, 'wins' => 1, 'losses' => 1, 'streak' => 1,
    ]));
}

/** @return array<string, mixed> */
function customPayload(TestResponse $response): array
{
    preg_match('#<script id="widget-data" type="application/json">(.*?)</script>#s', (string) $response->getContent(), $m);

    return json_decode($m[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR);
}

it('renders the compiled template with the player data in render.data, without the CSS', function (): void {
    $widget = Widget::factory()->custom('<div class="w" onclick="x">{{ rank_label }} · {{ lp }} LP</div>')->create();
    putCustomStats($widget->player);

    $json = $this->getJson(customRenderUrl($widget->public_token, '/data'))->assertOk()->json();

    expect($json['templateSlug'])->toBeNull()
        ->and($json['templateVersion'])->toBe(1)
        ->and($json['customHtml'])->toBe('<div class="w">Oro I · 10 LP</div>')
        ->and($json['customHash'])->toBe(sha1('<div class="w">Oro I · 10 LP</div>'))
        ->and($json['customCss'])->toBeNull();
});

it('embeds the compiled CSS only in render.show', function (): void {
    $widget = Widget::factory()->custom(css: 'body { color: red } .w { position: fixed }')->create();
    putCustomStats($widget->player);

    $payload = customPayload($this->get(customRenderUrl($widget->public_token))->assertOk());

    expect($payload['customCss'])->toBe('#w{color:red}#w .w{position:absolute}')
        ->and($payload['customHtml'])->toContain('Oro I');
});

it('uses the code revision as templateVersion so that saving reloads OBS', function (): void {
    $widget = Widget::factory()->custom()->create();
    $widget->forceFill(['code_revision' => 7])->save();

    $this->getJson(customRenderUrl($widget->public_token, '/data'))->assertJson(['templateVersion' => 7]);
});

it('sends no custom HTML while pending or disabled', function (): void {
    $widget = Widget::factory()->custom()->create();

    $this->getJson(customRenderUrl($widget->public_token, '/data'))
        ->assertJson(['status' => 'pending', 'customHtml' => null, 'customHash' => null]);

    $paused = Widget::factory()->custom()->paused()->create();
    $this->getJson(customRenderUrl($paused->public_token, '/data'))
        ->assertJson(['status' => 'disabled', 'customHtml' => null]);
});

it('shows custom widgets as disabled when the kill switch is off (AC-007-02)', function (): void {
    config(['custom_code.enabled' => false]);
    $widget = Widget::factory()->custom()->create();
    putCustomStats($widget->player);

    $this->getJson(customRenderUrl($widget->public_token, '/data'))
        ->assertJson(['status' => 'disabled', 'variables' => null, 'customHtml' => null, 'pollIntervalSeconds' => 300]);
});

it('leaves template widgets untouched', function (): void {
    $widget = Widget::factory()->create();
    putCustomStats($widget->player);

    $this->getJson(customRenderUrl($widget->public_token, '/data'))
        ->assertJson(['templateSlug' => 'compact-line', 'customHtml' => null, 'customCss' => null, 'customHash' => null]);
});

it('caches the re-sanitized output per revision and rendered HTML (AC-009-11)', function (): void {
    $widget = Widget::factory()->custom()->create();
    putCustomStats($widget->player, 10);
    $url = customRenderUrl($widget->public_token, '/data');

    $first = $this->getJson($url)->json('customHash');
    $key = "render:custom:{$widget->id}:1:".sha1('<div class="w">Oro I · 10 LP</div>');
    expect(Cache::get($key))->toBe('<div class="w">Oro I · 10 LP</div>');

    // Warm: no database, same output.
    DB::enableQueryLog();
    expect($this->getJson($url)->json('customHash'))->toBe($first)
        ->and(DB::getQueryLog())->toBe([]);

    // New data: new entry and new hash.
    putCustomStats($widget->player, 55);
    expect($this->getJson($url)->json('customHtml'))->toBe('<div class="w">Oro I · 55 LP</div>');
});

it('re-sanitizes the rendered output even if the stored template was tampered with', function (): void {
    $widget = Widget::factory()->custom()->create();
    // As if a bug or a direct database write left an unsafe text node in the stored AST.
    $widget->forceFill(['compiled_ast' => ['format' => 1, 'ast' => [['t' => 'text', 'v' => '<img src=x onerror=alert(1)><script>alert(1)</script>ok']]]])->save();
    putCustomStats($widget->player);

    $this->getJson(customRenderUrl($widget->public_token, '/data'))->assertJson(['customHtml' => '<img />ok']);
});

it('serves warm custom render.data fast (AC-009-11, p95 < 50 ms)', function (): void {
    $html = str_repeat('<div class="row" style="width: {{ winrate }}%"><img src="{{ emblem_url }}" alt="{{ rank_label }}"><span>{{ lp | number }} LP</span><svg viewBox="0 0 10 10"><circle cx="5" cy="5" r="4" fill="#fff"/></svg></div>', 20);
    config(['render.rate_per_minute' => 1000]);
    $widget = Widget::factory()->custom($html)->create();
    putCustomStats($widget->player);
    $url = customRenderUrl($widget->public_token, '/data');
    $this->getJson($url)->assertOk();

    $times = [];
    for ($i = 0; $i < 40; $i++) {
        $start = hrtime(true);
        $this->getJson($url)->assertOk();
        $times[] = (hrtime(true) - $start) / 1e6;
    }
    sort($times);

    expect($times[(int) floor(0.95 * (count($times) - 1))])->toBeLessThan(50.0);
})->group('perf');

it('relaxes the page policy only for custom widgets: inline styles and data: images (AC-009-14)', function (): void {
    $custom = Widget::factory()->custom()->create();
    $template = Widget::factory()->create();

    $customPolicy = (string) $this->get(customRenderUrl($custom->public_token))->headers->get('Content-Security-Policy');
    $templatePolicy = (string) $this->get(customRenderUrl($template->public_token))->headers->get('Content-Security-Policy');

    expect($customPolicy)->toContain("style-src 'self' 'unsafe-inline'")
        ->toContain('img-src \'self\' https://ddragon.leagueoflegends.com https://raw.communitydragon.org data:')
        ->toContain("script-src 'self';")
        ->toContain("default-src 'none'")
        ->and($templatePolicy)->toContain("style-src 'self';")
        ->not->toContain('data:')
        ->not->toContain('unsafe-inline');
});

it('serves the iframe fonts with CORS on any host and nothing else (AC-009-14)', function (): void {
    $font = $this->get('http://render.lolelo.test/frame-fonts/inter-latin-400-normal.woff2');

    $font->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertHeader('Content-Type', 'font/woff2')
        ->assertCookieMissing(config('session.cookie'));
    expect((string) $font->headers->get('Cache-Control'))->toContain('immutable');

    $this->get('http://localhost/frame-fonts/inter-latin-400-normal.woff2')->assertOk();
    $this->get('http://render.lolelo.test/frame-fonts/missing.woff2')->assertNotFound();
    $this->get('http://render.lolelo.test/frame-fonts/app.css')->assertNotFound();
});
