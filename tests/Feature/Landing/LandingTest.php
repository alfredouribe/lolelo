<?php

declare(strict_types=1);

use App\Data\Landing\LandingPageData;
use App\Models\User;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    // The landing follows the browser language (CR-007); these cases check the Spanish copy.
    $this->withHeader('Accept-Language', 'es');
    cache()->forever('ddragon:version', '16.22.1');
});

it('renders the landing with platforms, templates and demo data (AC-006-01)', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertiaPropsMatch(LandingPageData::class, 'Landing')
        ->assertInertia(fn (Assert $page) => $page
            ->where('defaultPlatform', 'LA1')
            ->has('templates', 14)
            ->where('templates.0.slug', 'compact-line')
            ->where('sampleVariables.riot_id', 'Kaiser#LAN')
            ->where('sampleVariables.rank_label', 'Platino II'));
});

it('ships the ShowmElo icons, manifest and share image (CR-010)', function (): void {
    $this->get('/')->assertOk()
        ->assertSee('/assets/images/svg/favicon.svg', false)
        ->assertSee('rel="manifest" href="/site.webmanifest"', false)
        ->assertSee('<meta name="theme-color" content="#0D0D14">', false)
        ->assertSee('og.png', false);

    $manifest = json_decode((string) file_get_contents(public_path('site.webmanifest')), true);
    expect($manifest['name'])->toBe('ShowmElo')
        ->and(public_path(ltrim($manifest['icons'][0]['src'], '/')))->toBeFile()
        ->and(public_path('assets/images/svg/showmelo-horizontal-color-fondo-oscuro.svg'))->toBeFile()
        ->and(public_path('assets/images/svg/simbolo-color.svg'))->toBeFile();
});

it('is also served to signed-in users (AC-006-08)', function (): void {
    $this->actingAs(User::factory()->create())->get('/')->assertOk();
});

it('renders the legal pages without an account (AC-006-10)', function (string $url, string $component): void {
    $this->get($url)->assertOk()->assertInertiaPropsMatch(null, $component);
})->with([
    ['/legal/terms', 'Legal/Terms'],
    ['/legal/privacy', 'Legal/Privacy'],
]);
