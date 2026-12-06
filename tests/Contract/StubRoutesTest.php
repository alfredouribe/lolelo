<?php

declare(strict_types=1);

use App\Data\Fixtures\WidgetFixtures;
use App\Data\Landing\LandingPageData;
use App\Data\Landing\TryPreviewResponseData;
use App\Data\Profile\ProfilePageData;
use App\Data\Render\WidgetRenderData;
use App\Data\Riot\RiotAccountsPageData;
use App\Data\Riot\VariablesPreviewData;
use App\Data\Shared\ErrorData;
use App\Data\Widgets\DashboardPageData;
use App\Data\Widgets\WidgetFormPageData;

/*
 * Every route in specs/contract.md answers in stub mode with a payload that
 * matches its DTO. This is the contract the frontend agents build against.
 */

beforeEach(function (): void {
    enableStubs();
});

describe('public pages', function (): void {
    it('renders the landing', function (): void {
        $this->get('/')->assertOk()->assertInertiaPropsMatch(LandingPageData::class, 'Landing');
    });

    it('renders legal pages without own props', function (string $uri, string $component): void {
        $this->get($uri)->assertOk()->assertInertiaPropsMatch(null, $component);
    })->with([
        ['/legal/terms', 'Legal/Terms'],
        ['/legal/privacy', 'Legal/Privacy'],
    ]);

    it('returns a try-preview', function (): void {
        $this->postJson('/try/preview', [
            'gameName' => 'Faker',
            'tagLine' => 'KR1',
            'platform' => 'KR',
            'queue' => 'RANKED_SOLO_5x5',
            'templateSlug' => 'card',
        ])->assertOk()->assertJsonMatchesDto(TryPreviewResponseData::class);
    });

    it('validates the try-preview request', function (): void {
        $this->postJson('/try/preview', [])->assertUnprocessable()->assertJsonValidationErrors(['gameName', 'tagLine', 'platform']);
    });
});

describe('auth', function (): void {
    it('redirects guests away from private pages', function (): void {
        $this->get('/dashboard')->assertRedirect('/');
        $this->getJson('/riot-accounts/1/variables?queue=RANKED_SOLO_5x5')
            ->assertUnauthorized()
            ->assertJsonMatchesDto(ErrorData::class);
    });

    it('logs in the fixture user and shares it', function (): void {
        $this->get('/auth/google/redirect')->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertiaPropsMatch(DashboardPageData::class, 'Dashboard/Index')
            ->assertInertia(fn ($page) => $page->where('auth.user.id', 1)->where('stubs', true));
    });

    it('logs out', function (): void {
        stubLogin();
        $this->post('/logout')->assertRedirect('/');
        $this->get('/dashboard')->assertRedirect('/');
    });
});

describe('private pages', function (): void {
    beforeEach(fn () => stubLogin());

    it('renders each page with its DTO', function (string $uri, string $component, string $dto): void {
        $this->get($uri)->assertOk()->assertInertiaPropsMatch($dto, $component);
    })->with([
        'dashboard' => ['/dashboard', 'Dashboard/Index', DashboardPageData::class],
        'dashboard empty' => ['/dashboard?empty=1', 'Dashboard/Index', DashboardPageData::class],
        'profile' => ['/profile', 'Profile/Edit', ProfilePageData::class],
        'riot accounts' => ['/riot-accounts', 'RiotAccounts/Index', RiotAccountsPageData::class],
        'riot accounts empty' => ['/riot-accounts?empty=1', 'RiotAccounts/Index', RiotAccountsPageData::class],
        'widget create' => ['/widgets/create', 'Widgets/Create', WidgetFormPageData::class],
        'widget create at limit' => ['/widgets/create?full=1', 'Widgets/Create', WidgetFormPageData::class],
        'widget edit' => ['/widgets/'.WidgetFixtures::ID.'/edit', 'Widgets/Edit', WidgetFormPageData::class],
    ]);

    it('returns variables previews', function (string $case): void {
        $this->getJson("/riot-accounts/1/variables?queue=RANKED_SOLO_5x5&case={$case}")
            ->assertOk()
            ->assertJsonMatchesDto(VariablesPreviewData::class);
    })->with(['ranked', 'master', 'unranked', 'losingStreak']);

    it('acknowledges actions with a flash', function (string $method, string $uri, array $body): void {
        $this->from('/dashboard')->{$method}($uri, $body)->assertRedirect()->assertSessionHas('success');
    })->with([
        'profile update' => ['patch', '/profile', ['name' => 'Nuevo nombre', 'locale' => 'es']],
        'riot link' => ['post', '/riot-accounts', ['gameName' => 'Faker', 'tagLine' => 'KR1', 'platform' => 'KR']],
        'riot delete' => ['delete', '/riot-accounts/1', []],
        'verification start' => ['post', '/riot-accounts/1/verification', []],
        'verification check' => ['post', '/riot-accounts/1/verification/check', []],
        'sync' => ['post', '/riot-accounts/1/sync', []],
        'widget delete' => ['delete', '/widgets/'.WidgetFixtures::ID, []],
        'token regenerate' => ['post', '/widgets/'.WidgetFixtures::ID.'/token', []],
    ]);

    it('validates actions with the request DTO', function (string $method, string $uri, array $fields): void {
        $this->from('/dashboard')->{$method}($uri, [])->assertRedirect('/dashboard')->assertSessionHasErrors($fields);
    })->with([
        'profile update' => ['patch', '/profile', ['name', 'locale']],
        'riot link' => ['post', '/riot-accounts', ['gameName', 'tagLine', 'platform']],
        'widget store' => ['post', '/widgets', ['name', 'riotAccountId', 'templateSlug', 'queue']],
        'widget update' => ['put', '/widgets/'.WidgetFixtures::ID, ['name', 'riotAccountId', 'templateSlug', 'queue']],
    ]);

    it('stores a widget and redirects to its editor', function (): void {
        $detail = WidgetFixtures::detail();

        $this->post('/widgets', [
            'name' => 'Mi widget',
            'riotAccountId' => $detail->riotAccountId,
            'templateSlug' => $detail->templateSlug?->value,
            'queue' => $detail->queue->value,
            'config' => $detail->config->toArray(),
            'isActive' => true,
        ])->assertRedirect('/widgets/'.WidgetFixtures::ID.'/edit')->assertSessionHas('success');
    });
});

describe('render domain', function (): void {
    $host = fn (): string => 'http://'.config('app.render_domain');

    it('serves the widget page with the data embedded', function () use ($host): void {
        $this->get($host().'/w/'.WidgetFixtures::TOKEN)
            ->assertOk()
            ->assertSee('<script id="widget-data" type="application/json">', false)
            ->assertDontSee('"puuid"', false);
    });

    it('serves widget data for every status', function (string $status) use ($host): void {
        $this->getJson($host().'/w/'.WidgetFixtures::TOKEN."/data?status={$status}")
            ->assertOk()
            ->assertJsonPath('status', $status)
            ->assertJsonMatchesDto(WidgetRenderData::class);
    })->with(['ok', 'stale', 'pending', 'unavailable', 'disabled']);

    it('returns 404 for unknown tokens', function () use ($host): void {
        $this->get($host().'/w/unknown')->assertNotFound();
        $this->getJson($host().'/w/unknown/data')
            ->assertNotFound()
            ->assertJsonPath('code', 'WIDGET_NOT_FOUND')
            ->assertJsonMatchesDto(ErrorData::class);
    });

    it('does not answer on the main domain', function (): void {
        $this->get('/w/'.WidgetFixtures::TOKEN)->assertNotFound();
    });
});
