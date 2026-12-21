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

it('is also served to signed-in users (AC-006-08)', function (): void {
    $this->actingAs(User::factory()->create())->get('/')->assertOk();
});

it('renders the legal pages without an account (AC-006-10)', function (string $url, string $component): void {
    $this->get($url)->assertOk()->assertInertiaPropsMatch(null, $component);
})->with([
    ['/legal/terms', 'Legal/Terms'],
    ['/legal/privacy', 'Legal/Privacy'],
]);
