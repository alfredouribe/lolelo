<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    cache()->forever('ddragon:version', '16.22.1');
});

it('picks the landing language from Accept-Language (CR-007)', function (?string $header, string $expected): void {
    $headers = $header === null ? [] : ['Accept-Language' => $header];

    $this->get('/', $headers)
        ->assertOk()
        ->assertHeader('Vary')
        ->assertInertia(fn (Assert $page) => $page->where('locale', $expected));
})->with([
    'Spanish (Mexico)' => ['es-MX,es;q=0.9,en;q=0.8', 'es'],
    'Spanish (Latin America)' => ['es-419', 'es'],
    'plain Spanish' => ['es', 'es'],
    'English first, Spanish second' => ['en-US,es;q=0.5', 'en'],
    'Spanish weighted above English' => ['en;q=0.4,es;q=0.9', 'es'],
    'Portuguese' => ['pt-BR,pt;q=0.9', 'en'],
    'Portuguese, then Spanish' => ['pt-BR,es;q=0.8', 'es'],
    'no header' => [null, 'en'],
]);

it('says it varies by Accept-Language on the landing', function (): void {
    expect(implode(',', $this->get('/', ['Accept-Language' => 'es'])->headers->all('vary')))->toContain('Accept-Language');
});

it('lets the selector cookie win over the browser (CR-007)', function (): void {
    $this->withCookie(SetLocale::COOKIE, 'es')
        ->get('/', ['Accept-Language' => 'en-US'])
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'es'));
});

it('ignores an unknown cookie value and falls back to the browser', function (): void {
    $this->withCookie(SetLocale::COOKIE, 'fr')
        ->get('/', ['Accept-Language' => 'es-MX'])
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'es'));
});

it('keeps the signed-in user language on the landing', function (): void {
    $user = User::factory()->create(['locale' => 'es']);

    $this->actingAs($user)
        ->get('/', ['Accept-Language' => 'en-US'])
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'es'));
});

it('only changes the landing: other guest pages stay in Spanish (BR-001-2)', function (): void {
    $this->get('/legal/terms', ['Accept-Language' => 'en-US'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'es'));
});

it('follows the visitor language on the try-it endpoint too', function (): void {
    $this->postJson('/try/preview', [], ['Accept-Language' => 'en-US'])
        ->assertUnprocessable();

    expect(app()->getLocale())->toBe('en');
});

it('stores the chosen language in a cookie and goes back to the landing (locale.update)', function (string $locale): void {
    $this->post('/locale', ['locale' => $locale])
        ->assertRedirect(route('home'))
        ->assertCookie(SetLocale::COOKIE, $locale);
})->with(['es', 'en']);

it('rejects a language outside the enum', function (): void {
    $this->from('/')->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
});

it('is for guests only', function (): void {
    $this->actingAs(User::factory()->create())
        ->post('/locale', ['locale' => 'en'])
        ->assertRedirect(route('dashboard'));
});
