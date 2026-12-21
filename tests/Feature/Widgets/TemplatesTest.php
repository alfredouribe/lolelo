<?php

declare(strict_types=1);

use App\Data\Enums\TemplateSlug;
use App\Data\Fixtures\TemplateFixtures;
use App\Models\Template;
use App\Support\Widgets\PublicToken;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds the 14 system templates with the fixture default config (AC-004-17)', function (): void {
    $this->seed(TemplateSeeder::class);
    $this->seed(TemplateSeeder::class); // idempotent

    expect(Template::count())->toBe(14);

    foreach (TemplateSlug::cases() as $slug) {
        $template = Template::where('slug', $slug->value)->sole();
        expect($template->is_system)->toBeTrue()
            ->and($template->version)->toBe(1)
            ->and($template->default_config->toJson())->toBe(TemplateFixtures::defaultConfig($slug)->toJson());
    }
});

it('generates unique 32-char base62 public tokens (AC-004-09)', function (): void {
    $tokens = collect(range(1, 200))->map(fn () => PublicToken::generate());

    expect($tokens->unique())->toHaveCount(200);
    $tokens->each(fn (string $t) => expect($t)->toMatch('/^[0-9A-Za-z]{32}$/'));
});

it('builds the public URL on the render domain with the APP_URL scheme', function (): void {
    config(['app.url' => 'https://lolelo.test', 'app.render_domain' => 'render.lolelo.test']);

    expect(PublicToken::url('abc'))->toBe('https://render.lolelo.test/w/abc');
});

it('keeps the APP_URL port for local servers', function (): void {
    config(['app.url' => 'http://localhost:8000', 'app.render_domain' => '127.0.0.1']);

    expect(PublicToken::url('abc'))->toBe('http://127.0.0.1:8000/w/abc');
});
