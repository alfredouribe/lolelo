<?php

declare(strict_types=1);

use App\CustomCode\CodeStarters;
use App\CustomCode\CompileCustomCode;
use App\Data\CustomCode\CodeRevisionData;
use App\Data\CustomCode\CustomPreviewData;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Shared\ErrorData;
use App\Data\Widgets\WidgetFormPageData;
use App\Models\User;
use App\Models\Widget;
use App\Models\WidgetCodeRevision;
use App\Stats\CachedStats;
use App\Stats\StatsCache;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../Widgets/WidgetTestHelpers.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    cache()->forever('ddragon:version', '16.22.1');
    $this->seed(TemplateSeeder::class);
    $this->riot = fakeRiot()->seedPlayer('Kaiser', 'LAN', Platform::LA1, puuid: 'p1');
    $this->user = User::factory()->create();
});

/** A WidgetUpsertData payload in code mode. */
function editorPayload(string $html = '<div class="w">{{ rank_label }}</div>', string $css = '.w { color: #fff }', array $overrides = []): array
{
    return widgetPayload([
        'mode' => 'custom',
        'templateSlug' => null,
        'customHtml' => $html,
        'customCss' => $css,
        ...$overrides,
    ]);
}

/** A widgets.preview body with an example player. */
function previewBody(array $overrides = []): array
{
    return [
        'html' => '<div class="w">{{ rank_label }} · {{ lp }} LP</div>',
        'css' => '.w { color: #fff }',
        'locale' => 'es',
        'source' => 'sample',
        'sample' => 'ranked',
        ...$overrides,
    ];
}

// ---------------------------------------------------------------- form page

it('sends the editor props: kill switch, starters, variables, filters and revisions (AC-007-02/05/09/14)', function (): void {
    $widget = Widget::factory()->for($this->user)->custom()->create();
    $widget->codeRevisions()->create(['custom_html' => 'a', 'custom_css' => 'b', 'size_bytes' => 2]);

    $props = $this->actingAs($this->user)->get("/widgets/{$widget->id}/edit")
        ->assertOk()
        ->assertInertiaPropsMatch(WidgetFormPageData::class, 'Widgets/Edit')
        ->viewData('page')['props'];

    expect($props['customCodeEnabled'])->toBeTrue()
        ->and(array_column($props['starters'], 'slug'))->toBe(['compact-line', 'card', 'badge-only', 'vertical', 'neon', 'esports', 'glass', 'split', 'clockwork', 'abyss', 'stripes', 'forge', 'circuit', 'spectral'])
        ->and($props['starters'][0]['name'])->toBe('Línea compacta')
        ->and(array_column($props['templateVariables'], 'name'))->toContain('rank_label', 'lp')
        ->and($props['templateFilters'])->not->toBeEmpty()
        ->and($props['revisions'])->toHaveCount(1)
        ->and($props['revisions'][0])->toHaveKeys(['id', 'createdAt', 'sizeBytes'])
        ->and($props['revisions'][0])->not->toHaveKey('html')
        ->and($props['widget']['mode'])->toBe('custom')
        ->and($props['widget']['templateSlug'])->toBeNull()
        ->and($props['widget']['customHtml'])->toContain('{{ rank_label }}')
        ->and($props['widget']['codeRevision'])->toBe(1);
});

it('marks custom widgets on the dashboard (AC-007-16)', function (): void {
    Widget::factory()->for($this->user)->custom()->create();

    $widgets = $this->actingAs($this->user)->get('/dashboard')->viewData('page')['props']['widgets'];

    expect($widgets[0]['mode'])->toBe('custom')
        ->and($widgets[0]['templateSlug'])->toBeNull();
});

it('ships 4 starters that compile without any diagnostic (AC-007-09)', function (): void {
    foreach (CodeStarters::all() as $starter) {
        $compiled = (new CompileCustomCode)->handle($starter->html, $starter->css);

        expect($compiled->ok())->toBeTrue("{$starter->slug->value} does not compile")
            ->and($compiled->diagnostics)->toBe([], "{$starter->slug->value} has diagnostics");
    }
});

// ---------------------------------------------------------------- save

it('creates a custom widget with no template, compiled code and a first revision (AC-007-10/13, BR-007-1)', function (): void {
    $this->actingAs($this->user)->post('/widgets', editorPayload())
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Widget creado');

    $widget = Widget::query()->sole();
    expect($widget->template_id)->toBeNull()
        ->and($widget->isCustom())->toBeTrue()
        ->and($widget->custom_html)->toBe('<div class="w">{{ rank_label }}</div>')
        ->and($widget->compiled_css)->toContain('#w .w')
        ->and($widget->compiled_ast)->toBeArray()
        ->and($widget->code_revision)->toBe(1)
        ->and($widget->codeRevisions()->count())->toBe(1);
});

it('rejects code with errors with positions per field and saves nothing (AC-007-10)', function (): void {
    $this->actingAs($this->user)->from('/widgets/create')
        ->post('/widgets', editorPayload('<div>{{ nope }}</div>', '.w { color: {{ lp }} }'))
        ->assertRedirect('/widgets/create')
        ->assertSessionHasErrors(['customHtml', 'customCss']);

    $errors = session('errors')->getBag('default');
    expect($errors->first('customHtml'))->toStartWith('L1:C6 ')
        ->and(Widget::query()->count())->toBe(0);
});

it('saves code with warnings and says how many (AC-007-10)', function (): void {
    $this->actingAs($this->user)
        ->post('/widgets', editorPayload('<div class="w">{{ lp }}<script>alert(1)</script><iframe></iframe></div>'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Guardado con 2 avisos: se quitó código no permitido');

    expect(Widget::query()->sole()->compiled_html)->not->toContain('script');
});

it('requires customHtml in custom mode and templateSlug otherwise', function (): void {
    $this->actingAs($this->user)->from('/widgets/create')
        ->post('/widgets', editorPayload(overrides: ['customHtml' => null]))
        ->assertSessionHasErrors(['customHtml'])
        ->assertSessionDoesntHaveErrors(['templateSlug']);

    $this->actingAs($this->user)->from('/widgets/create')
        ->post('/widgets', widgetPayload(['templateSlug' => null]))
        ->assertSessionHasErrors(['templateSlug']);
});

it('rejects saving in custom mode while the kill switch is off (AC-007-02)', function (): void {
    config(['custom_code.enabled' => false]);

    $this->actingAs($this->user)->from('/widgets/create')
        ->post('/widgets', editorPayload())
        ->assertSessionHasErrors(['widget' => __('widgets.errors.custom_code_disabled')]);

    expect(Widget::query()->count())->toBe(0);
});

it('keeps the code when switching back to a template (AC-007-03)', function (): void {
    $widget = Widget::factory()->for($this->user)->custom()->create();

    $this->actingAs($this->user)->put("/widgets/{$widget->id}", widgetPayload())->assertSessionHasNoErrors();

    $widget->refresh();
    expect($widget->isCustom())->toBeFalse()
        ->and($widget->custom_html)->not->toBeNull()
        ->and($widget->custom_css)->not->toBeNull();
});

// ---------------------------------------------------------------- revisions

it('bumps code_revision and records a revision only when the code changes (AC-007-13/15)', function (): void {
    $this->actingAs($this->user)->post('/widgets', editorPayload());
    $widget = Widget::query()->sole();

    $this->put("/widgets/{$widget->id}", editorPayload(overrides: ['name' => 'Otro nombre']))->assertSessionHasNoErrors();
    expect($widget->refresh()->code_revision)->toBe(1)
        ->and($widget->codeRevisions()->count())->toBe(1);

    $this->put("/widgets/{$widget->id}", editorPayload('<b>{{ lp }}</b>'))->assertSessionHasNoErrors();
    expect($widget->refresh()->code_revision)->toBe(2)
        ->and($widget->codeRevisions()->count())->toBe(2);
});

it('keeps only the 20 newest revisions (AC-007-13)', function (): void {
    $this->actingAs($this->user)->post('/widgets', editorPayload('<b>0</b>'));
    $widget = Widget::query()->sole();

    foreach (range(1, 22) as $i) {
        $this->put("/widgets/{$widget->id}", editorPayload("<b>{$i}</b>"))->assertSessionHasNoErrors();
    }

    $revisions = $widget->codeRevisions()->orderBy('id')->pluck('custom_html')->all();
    expect($revisions)->toHaveCount(20)
        ->and($revisions[0])->toBe('<b>3</b>')
        ->and($revisions[19])->toBe('<b>22</b>');
});

it('returns a revision with its code (AC-007-14)', function (): void {
    $widget = Widget::factory()->for($this->user)->custom()->create();
    $revision = $widget->codeRevisions()->create(['custom_html' => '<b>v1</b>', 'custom_css' => 'b{}', 'size_bytes' => 12]);

    $this->actingAs($this->user)->getJson("/widgets/{$widget->id}/revisions/{$revision->id}")
        ->assertOk()
        ->assertExactJson(CodeRevisionData::from([
            'id' => $revision->id,
            'createdAt' => $revision->created_at->utc()->format('Y-m-d\TH:i:s\Z'),
            'html' => '<b>v1</b>',
            'css' => 'b{}',
        ])->toArray());
});

it('answers 404 for a revision of someone else or of another widget (AC-007-14)', function (): void {
    $mine = Widget::factory()->for($this->user)->custom()->create();
    $other = Widget::factory()->for($this->user)->custom()->create();
    $foreign = Widget::factory()->custom()->create();
    $revision = $other->codeRevisions()->create(['custom_html' => 'x', 'custom_css' => '', 'size_bytes' => 1]);
    $foreignRevision = $foreign->codeRevisions()->create(['custom_html' => 'x', 'custom_css' => '', 'size_bytes' => 1]);

    $this->actingAs($this->user)->getJson("/widgets/{$mine->id}/revisions/{$revision->id}")->assertNotFound();
    $this->getJson("/widgets/{$foreign->id}/revisions/{$foreignRevision->id}")->assertNotFound();
});

it('deletes revisions with their widget', function (): void {
    $widget = Widget::factory()->for($this->user)->custom()->create();
    $widget->codeRevisions()->create(['custom_html' => 'x', 'custom_css' => '', 'size_bytes' => 1]);

    $this->actingAs($this->user)->delete("/widgets/{$widget->id}");

    expect(WidgetCodeRevision::query()->count())->toBe(0);
});

// ---------------------------------------------------------------- preview

it('previews with an example player (AC-007-07/08)', function (): void {
    $json = $this->actingAs($this->user)->postJson('/widgets/preview', previewBody())
        ->assertOk()
        ->json();

    expect(CustomPreviewData::validateAndCreate($json))->toBeInstanceOf(CustomPreviewData::class)
        ->and($json['html'])->toBe('<div class="w">Platino II · 57 LP</div>')
        ->and($json['css'])->toContain('#w .w')
        ->and($json['diagnostics'])->toBe([])
        ->and($json['variables']['lp'])->toBe(57);
});

it('previews every example (AC-007-08)', function (string $sample, string $expected): void {
    $html = $this->actingAs($this->user)->postJson('/widgets/preview', previewBody(['sample' => $sample, 'html' => '<p>{{ rank_label }}</p>']))
        ->assertOk()
        ->json('html');

    expect($html)->toBe("<p>{$expected}</p>");
})->with([
    'ranked' => ['ranked', 'Platino II'],
    'apex' => ['apex', 'Retador'],
    'unranked' => ['unranked', 'Sin clasificar'],
    'losing' => ['losing', 'Oro IV'],
]);

it('returns all diagnostics and no html when the code has errors (AC-007-06/07)', function (): void {
    $json = $this->actingAs($this->user)->postJson('/widgets/preview', previewBody(['html' => '<div>{{ nope }}</div>', 'css' => 'a { color: {{ lp }} }']))
        ->assertOk()
        ->json();

    expect($json['html'])->toBeNull()
        ->and($json['css'])->toBeNull()
        ->and(array_column($json['diagnostics'], 'source'))->toBe(['html', 'css'])
        ->and($json['diagnostics'][0])->toMatchArray(['severity' => 'error', 'line' => 1, 'column' => 6]);
});

it('previews sanitized html with the warnings (AC-007-06)', function (): void {
    $json = $this->actingAs($this->user)->postJson('/widgets/preview', previewBody(['html' => '<p onclick="x()">{{ lp }}</p><script>alert(1)</script>']))
        ->assertOk()
        ->json();

    expect($json['html'])->toBe('<p>57</p>')
        ->and(array_column($json['diagnostics'], 'severity'))->each->toBe('warning')
        ->and($json['diagnostics'])->toHaveCount(2);
});

it('previews with the cached data of the chosen player (AC-007-08)', function (): void {
    $json = $this->actingAs($this->user)->postJson('/widgets/preview', previewBody([
        'source' => 'player', 'sample' => null,
        'gameName' => 'Kaiser', 'tagLine' => 'LAN', 'platform' => 'LA1', 'queue' => 'RANKED_SOLO_5x5',
        'html' => '<p>{{ riot_id }}</p>',
    ]))->assertOk()->json();

    // No cached stats yet → the ranked example; the player is resolved all the same.
    expect($json['html'])->toBe('<p>Kaiser#LAN</p>');
});

it('answers 404 when the preview player does not exist', function (): void {
    $this->actingAs($this->user)->postJson('/widgets/preview', previewBody([
        'source' => 'player', 'gameName' => 'Nadie', 'tagLine' => 'LAN', 'platform' => 'LA1', 'queue' => 'RANKED_SOLO_5x5',
    ]))->assertNotFound()->assertJsonPath('code', 'RIOT_ACCOUNT_NOT_FOUND');
});

it('validates the preview body', function (): void {
    $this->actingAs($this->user)->postJson('/widgets/preview', ['source' => 'player'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['html', 'css', 'locale', 'gameName', 'tagLine', 'platform', 'queue']);

    $this->postJson('/widgets/preview', previewBody(['sample' => null]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['sample']);

    $this->postJson('/widgets/preview', previewBody(['html' => str_repeat('a', 51201)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['html']);
});

it('answers 503 CUSTOM_CODE_DISABLED with the kill switch off (AC-007-02)', function (): void {
    config(['custom_code.enabled' => false]);

    $json = $this->actingAs($this->user)->postJson('/widgets/preview', previewBody())
        ->assertStatus(503)
        ->json();

    expect(ErrorData::from($json)->code->value)->toBe('CUSTOM_CODE_DISABLED');
});

it('limits previews to 60 a minute per user (BR-007-4)', function (): void {
    config(['custom_code.preview_per_minute' => 2]);

    $this->actingAs($this->user)->postJson('/widgets/preview', previewBody())->assertOk();
    $this->postJson('/widgets/preview', previewBody())->assertOk();
    $this->postJson('/widgets/preview', previewBody())->assertTooManyRequests();

    $this->actingAs(User::factory()->create())->postJson('/widgets/preview', previewBody())->assertOk();
});

it('requires login for preview and revisions', function (): void {
    $this->postJson('/widgets/preview', previewBody())->assertUnauthorized();
});

// ---------------------------------------------------------------- render

it('renders a saved custom widget with the new code_revision as templateVersion (AC-007-15)', function (): void {
    $this->actingAs($this->user)->post('/widgets', editorPayload('<p>{{ riot_id }}</p>'));
    $widget = Widget::query()->sole();
    app(StatsCache::class)->put($widget->player, Queue::RankedSolo, CachedStats::fromArray([
        'fresh_until' => now()->getTimestamp() + 60, 'synced_at' => '2026-12-20T12:00:00Z', 'game_name' => 'Kaiser', 'tag_line' => 'LAN',
        'tier' => 'GOLD', 'division' => 'I', 'lp' => 10, 'wins' => 1, 'losses' => 1, 'streak' => 1,
    ]));

    $data = $this->getJson('http://'.config('app.render_domain')."/w/{$widget->public_token}/data")->assertOk()->json();

    expect($data['templateSlug'])->toBeNull()
        ->and($data['templateVersion'])->toBe(1)
        ->and($data['customHtml'])->toBe('<p>Kaiser#LAN</p>');
});
