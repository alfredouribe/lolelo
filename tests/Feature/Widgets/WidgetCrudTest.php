<?php

declare(strict_types=1);

use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Widgets\DashboardPageData;
use App\Data\Widgets\WidgetFormPageData;
use App\Models\Player;
use App\Models\Template;
use App\Models\User;
use App\Models\Widget;
use App\Riot\Exceptions\RiotUnavailable;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/WidgetTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    cache()->forever('ddragon:version', '16.22.1');
    $this->seed(TemplateSeeder::class);
    $this->riot = fakeRiot()
        ->seedPlayer('Kaiser', 'LAN', Platform::LA1, puuid: 'p1')
        ->seedPlayer('Smurf', 'LAN', Platform::LA1, puuid: 'p2');
    $this->user = User::factory()->create();
});

// ---------------------------------------------------------------- dashboard

it('lists the user widgets on the dashboard (AC-004-01)', function (): void {
    Widget::factory()->for($this->user)->create(['name' => 'Mío']);
    Widget::factory()->create(['name' => 'Ajeno']);

    $response = $this->actingAs($this->user)->get('/dashboard')
        ->assertOk()
        ->assertInertiaPropsMatch(DashboardPageData::class, 'Dashboard/Index');

    $props = $response->viewData('page')['props'];
    expect($props['widgets'])->toHaveCount(1)
        ->and($props['widgets'][0]['name'])->toBe('Mío')
        ->and($props['widgets'][0]['templateSlug'])->toBe('compact-line')
        ->and($props['widgets'][0]['publicUrl'])->toContain('/w/')
        ->and($props['limits'])->toBe(['maxWidgets' => 20, 'widgetsCount' => 1]);
});

it('shows an empty dashboard (AC-004-02)', function (): void {
    $this->actingAs($this->user)->get('/dashboard')
        ->assertOk()
        ->assertInertiaPropsMatch(DashboardPageData::class, 'Dashboard/Index');
});

it('requires login', function (): void {
    $this->get('/dashboard')->assertRedirect('/');
    $this->get('/widgets/create')->assertRedirect('/');
});

// ---------------------------------------------------------------- create / edit pages

it('renders the create page with the 14 templates and platforms (AC-004-04, CR-005, CR-006)', function (): void {
    $props = $this->actingAs($this->user)->get('/widgets/create')
        ->assertOk()
        ->assertInertiaPropsMatch(WidgetFormPageData::class, 'Widgets/Create')
        ->viewData('page')['props'];

    expect($props['widget'])->toBeNull()
        ->and(array_column($props['templates'], 'slug'))->toBe(['compact-line', 'card', 'badge-only', 'vertical', 'neon', 'esports', 'glass', 'split', 'clockwork', 'abyss', 'stripes', 'forge', 'circuit', 'spectral'])
        ->and($props['defaultPlatform'])->toBe('LA1')
        ->and($props['platforms'][0])->toBe(['value' => 'LA1', 'label' => 'Latinoamérica Norte (LA1)', 'region' => 'americas']);
});

it('renders the edit page with the widget and its player (AC-004-23)', function (): void {
    $widget = Widget::factory()->for($this->user)->create();

    $props = $this->actingAs($this->user)->get("/widgets/{$widget->id}/edit")
        ->assertOk()
        ->assertInertiaPropsMatch(WidgetFormPageData::class, 'Widgets/Edit')
        ->viewData('page')['props'];

    expect($props['widget']['id'])->toBe($widget->id)
        ->and($props['widget']['player']['riotId'])->toBe($widget->player->riot_id);
});

// ---------------------------------------------------------------- store

it('creates a widget resolving the player from the Riot ID (AC-004-09/22)', function (): void {
    $response = $this->actingAs($this->user)->post('/widgets', widgetPayload(['tagLine' => '#LAN ', 'gameName' => ' Kaiser']));

    $widget = Widget::sole();
    $response->assertRedirect("/widgets/{$widget->id}/edit")->assertSessionHas('success', 'Widget creado');

    expect($widget->user_id)->toBe($this->user->id)
        ->and($widget->player->riot_id)->toBe('Kaiser#LAN')
        ->and($widget->template->slug)->toBe('compact-line')
        ->and($widget->queue)->toBe(Queue::RankedSolo)
        ->and($widget->public_token)->toMatch('/^[0-9A-Za-z]{32}$/')
        ->and(json_decode($widget->config->toJson(), true))->toBe(widgetPayload()['config']);
});

it('reuses the shared player row across widgets and users (AC-004-24)', function (): void {
    $this->actingAs($this->user)->post('/widgets', widgetPayload());
    $this->actingAs(User::factory()->create())->post('/widgets', widgetPayload(['gameName' => 'kaiser', 'tagLine' => 'lan']));

    expect(Widget::count())->toBe(2)->and(Player::count())->toBe(1);
});

it('maps Riot failures to field errors and saves nothing (AC-004-11)', function (array $payload, ?Throwable $fail, string $field): void {
    if ($fail !== null) {
        fakeRiot()->failNext($fail);
    }

    $this->actingAs($this->user)->from('/widgets/create')->post('/widgets', widgetPayload($payload))
        ->assertRedirect('/widgets/create')
        ->assertSessionHasErrors($field);

    expect(Widget::count())->toBe(0);
})->with([
    'unknown Riot ID' => [['gameName' => 'Nadie'], null, 'gameName'],
    'no summoner on platform' => [['platform' => 'KR'], null, 'platform'],
    'Riot down' => [[], new RiotUnavailable('boom'), 'riot'],
]);

it('validates the config against WidgetConfigData (AC-004-11, BR-004-2)', function (): void {
    $this->actingAs($this->user)->from('/widgets/create')
        ->post('/widgets', widgetPayload(['config' => ['colors' => ['text' => 'red']], 'name' => '']))
        ->assertSessionHasErrors(['config.colors.text', 'name']);
});

it('saves the name scale (AC-004-27, CR-009)', function (): void {
    $this->actingAs($this->user)->post('/widgets', widgetPayload(['config' => ['nameScale' => 70]]))
        ->assertSessionHasNoErrors();

    expect(Widget::sole()->config->nameScale)->toBe(70);
});

it('rejects a name scale out of range or off the 5 step (AC-004-27)', function (int $scale): void {
    $this->actingAs($this->user)->from('/widgets/create')
        ->post('/widgets', widgetPayload(['config' => ['nameScale' => $scale]]))
        ->assertSessionHasErrors('config.nameScale');

    expect(Widget::count())->toBe(0);
})->with(['too small' => 45, 'too big' => 155, 'off step' => 72]);

it('reads a stored config without nameScale as 100 (AC-004-27)', function (): void {
    $this->actingAs($this->user)->post('/widgets', widgetPayload());
    $widget = Widget::sole();
    $config = json_decode((string) DB::table('widgets')->value('config'), true);
    unset($config['nameScale']);
    DB::table('widgets')->update(['config' => json_encode($config)]);

    expect($widget->fresh()->config->nameScale)->toBe(100);
});

it('enforces the 20 widget limit (BR-004-1)', function (): void {
    $player = Player::factory()->create();
    Widget::factory()->count(20)->for($this->user)->for($player)->create();

    $this->actingAs($this->user)->from('/widgets/create')->post('/widgets', widgetPayload())
        ->assertSessionHasErrors('widget');

    expect($this->user->widgets()->count())->toBe(20);
});

// ---------------------------------------------------------------- update

it('saves changes without touching the token (AC-004-10, BR-004-4)', function (): void {
    $this->actingAs($this->user)->post('/widgets', widgetPayload());
    $widget = Widget::sole();
    $token = $widget->public_token;
    $calls = fakeRiot()->callCount('accountByRiotId');

    $this->actingAs($this->user)->from("/widgets/{$widget->id}/edit")
        ->put("/widgets/{$widget->id}", widgetPayload([
            'name' => 'Nuevo',
            'templateSlug' => TemplateSlug::Card->value,
            'queue' => 'RANKED_FLEX_SR',
            'isActive' => false,
        ]))
        ->assertRedirect("/widgets/{$widget->id}/edit")
        ->assertSessionHas('success', 'Cambios guardados');

    $widget->refresh();
    expect($widget->name)->toBe('Nuevo')
        ->and($widget->template->slug)->toBe('card')
        ->and($widget->queue)->toBe(Queue::RankedFlex)
        ->and($widget->is_active)->toBeFalse()
        ->and($widget->public_token)->toBe($token)
        // Same Riot ID → no Riot call, so edits work even with Riot down.
        ->and(fakeRiot()->callCount('accountByRiotId'))->toBe($calls);
});

it('changes the followed player keeping the URL (AC-004-23, BR-004-4)', function (): void {
    $this->actingAs($this->user)->post('/widgets', widgetPayload());
    $widget = Widget::sole();
    $token = $widget->public_token;

    $this->actingAs($this->user)->put("/widgets/{$widget->id}", widgetPayload(['gameName' => 'Smurf']))
        ->assertSessionHasNoErrors();

    $widget->refresh();
    expect($widget->player->riot_id)->toBe('Smurf#LAN')->and($widget->public_token)->toBe($token);
});

// ---------------------------------------------------------------- destroy + ownership

it('deletes a widget (AC-004-15)', function (): void {
    $widget = Widget::factory()->for($this->user)->create();

    $this->actingAs($this->user)->delete("/widgets/{$widget->id}")
        ->assertRedirect('/dashboard')
        ->assertSessionHas('success', 'Widget eliminado');

    expect(Widget::count())->toBe(0)->and(Player::count())->toBe(1);
});

it('answers 404 for widgets of other users (AC-004-16)', function (): void {
    $widget = Widget::factory()->create();

    $this->actingAs($this->user)->get("/widgets/{$widget->id}/edit")->assertNotFound();
    $this->actingAs($this->user)->put("/widgets/{$widget->id}", widgetPayload())->assertNotFound();
    $this->actingAs($this->user)->delete("/widgets/{$widget->id}")->assertNotFound();
    $this->actingAs($this->user)->post("/widgets/{$widget->id}/sync")->assertNotFound();
    $this->actingAs($this->user)->get('/widgets/not-a-uuid/edit')->assertNotFound();

    expect(Widget::count())->toBe(1);
});

it('deletes widgets with their user, keeping the shared player', function (): void {
    Widget::factory()->for($this->user)->create();

    $this->user->delete();

    expect(Widget::count())->toBe(0)->and(Player::count())->toBe(1)->and(Template::count())->toBe(14);
});
