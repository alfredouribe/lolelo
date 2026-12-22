<?php

declare(strict_types=1);

use App\Http\Controllers\Seo\SeoController;
use App\Http\Middleware\SetLocale;
use App\Inertia\PublicPagesSsrGateway;
use App\Models\User;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Ssr\Gateway;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(TemplateSeeder::class);
    cache()->forever('ddragon:version', '16.22.1');
    config(['app.url' => 'https://showmelo.site', 'app.name' => 'ShowmElo']);
});

// ---------------------------------------------------------------- ?lang (CR-011)

it('lets ?lang pick the landing language over the cookie and the browser', function (string $lang): void {
    $this->withCookie(SetLocale::COOKIE, $lang === 'es' ? 'en' : 'es')
        ->get("/?lang={$lang}", ['Accept-Language' => $lang === 'es' ? 'en' : 'es'])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('locale', $lang))
        ->assertCookieMissing(SetLocale::COOKIE);
})->with(['es', 'en']);

it('ignores unknown ?lang values', function (): void {
    $this->get('/?lang=fr', ['Accept-Language' => 'es-MX'])
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'es'));
});

// ---------------------------------------------------------------- <head>

it('prints canonical, hreflang, Open Graph and JSON-LD on the landing', function (): void {
    $html = $this->get('/?lang=es')->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="canonical" href="https://showmelo.site/?lang=es">')
        ->toContain('hreflang="es" href="https://showmelo.site/?lang=es"')
        ->toContain('hreflang="en" href="https://showmelo.site/?lang=en"')
        ->toContain('hreflang="x-default" href="https://showmelo.site/"')
        ->toContain('<meta property="og:locale" content="es_MX">')
        ->toContain('<meta property="og:image" content="https://showmelo.site/og.png">')
        ->toContain('<title inertia>Tu rango de LoL en OBS, en un minuto · ShowmElo</title>')
        ->and(substr_count($html, '<title'))->toBe(1);

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);
    $graph = collect(json_decode($m[1], true)['@graph'])->keyBy('@type');

    expect($graph->keys()->all())->toBe(['WebSite', 'Organization', 'WebApplication', 'FAQPage'])
        ->and($graph['WebApplication']['offers']['price'])->toBe('0')
        ->and($graph['FAQPage']['mainEntity'])->toHaveCount(3)
        ->and($graph['FAQPage']['mainEntity'][2]['acceptedAnswer']['text'])->toStartWith('No. ShowmElo no está respaldado');
});

it('uses / as canonical when the language comes from the browser', function (): void {
    expect($this->get('/', ['Accept-Language' => 'en'])->getContent())
        ->toContain('<link rel="canonical" href="https://showmelo.site/">')
        ->toContain('<meta property="og:locale" content="en_US">');
});

it('gives the legal pages their own title, description and canonical', function (string $url, string $title): void {
    expect($this->get($url)->assertOk()->getContent())
        ->toContain("<title inertia>{$title} · ShowmElo</title>")
        ->toContain("<link rel=\"canonical\" href=\"https://showmelo.site{$url}\">")
        ->not->toContain('hreflang')
        ->not->toContain('application/ld+json');
})->with([
    ['/legal/terms', 'Términos y condiciones'],
    ['/legal/privacy', 'Aviso de privacidad'],
]);

it('keeps SEO tags out of the app pages', function (): void {
    $this->actingAs(User::factory()->create());
    expect($this->get('/dashboard')->getContent())->not->toContain('rel="canonical"');
});

// ---------------------------------------------------------------- robots, sitemap, llms

it('serves robots.txt from APP_URL, open to AI crawlers and closed on app paths', function (): void {
    $response = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    $body = $response->getContent();

    expect($body)->toContain("User-agent: *\nAllow: /")
        ->toContain('Sitemap: https://showmelo.site/sitemap.xml')
        ->toContain('Disallow: /dashboard');
    foreach (SeoController::AI_CRAWLERS as $bot) {
        expect($body)->toContain("User-agent: {$bot}\nAllow: /");
    }
});

it('serves a valid sitemap with both languages and the legal pages', function (): void {
    $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent());

    $locs = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));
    expect($locs)->toBe([
        'https://showmelo.site/?lang=es',
        'https://showmelo.site/?lang=en',
        'https://showmelo.site/legal/terms',
        'https://showmelo.site/legal/privacy',
    ]);
});

it('serves llms.txt describing the product with its links', function (): void {
    $body = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')->getContent();

    expect($body)->toStartWith("# ShowmElo\n\n> ShowmElo (https://showmelo.site)")
        ->toContain('14 designs')
        ->toContain('not endorsed by Riot Games')
        ->toContain('{{ rank_label }}')
        ->toContain('](https://showmelo.site/?lang=es)')
        ->toContain('## En español');
});

// ---------------------------------------------------------------- FAQ in sync with the landing

it('keeps the server FAQ identical to the landing FAQ (lang vs resources/js/i18n)', function (string $locale): void {
    $ts = (string) file_get_contents(resource_path("js/i18n/{$locale}.ts"));
    foreach ((array) trans('landing.faq', [], $locale) as [$question, $answer]) {
        expect($ts)->toContain("'{$question}'")->toContain("'{$answer}'");
    }
})->with(['es', 'en']);

// ---------------------------------------------------------------- SSR gateway

it('renders only the public pages on the SSR process, with short timeouts', function (): void {
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);
    Http::fake(['127.0.0.1:13714/render' => Http::response(['head' => ['<meta name="ssr" content="1">'], 'body' => '<div id="app">SSR</div>'])]);

    expect(app(Gateway::class))->toBeInstanceOf(PublicPagesSsrGateway::class);
    expect($this->get('/legal/terms')->getContent())->toContain('<meta name="ssr" content="1">')->toContain('<div id="app">SSR</div>')
        ->not->toContain('<title inertia>Términos');

    $this->actingAs(User::factory()->create());
    expect($this->get('/dashboard')->getContent())->not->toContain('<div id="app">SSR</div>');
    Http::assertSentCount(1);
    Http::assertSent(fn (ClientRequest $request) => $request->url() === 'http://127.0.0.1:13714/render');
});

it('falls back to client rendering when the SSR process fails', function (): void {
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);
    Http::fake(['127.0.0.1:13714/render' => Http::response('boom', 500)]);

    expect($this->get('/legal/privacy')->assertOk()->getContent())
        ->toContain('data-page=')
        ->toContain('<title inertia>Aviso de privacidad · ShowmElo</title>');
});
