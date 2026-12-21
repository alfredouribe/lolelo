<?php

declare(strict_types=1);

use App\Data\Fixtures\WidgetFixtures;
use App\Data\Landing\LandingPageData;
use App\Data\Landing\TryPreviewResponseData;
use App\Data\Players\PlayerLookupData;
use App\Data\Profile\ProfilePageData;
use App\Data\Render\WidgetRenderData;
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
        $this->getJson('/players/lookup?gameName=Faker&tagLine=KR1&platform=KR&queue=RANKED_SOLO_5x5')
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
        'widget create' => ['/widgets/create', 'Widgets/Create', WidgetFormPageData::class],
        'widget create at limit' => ['/widgets/create?full=1', 'Widgets/Create', WidgetFormPageData::class],
        'widget edit' => ['/widgets/'.WidgetFixtures::ID.'/edit', 'Widgets/Edit', WidgetFormPageData::class],
    ]);

    it('looks up a player with a preview', function (string $case, string $status): void {
        $this->getJson("/players/lookup?gameName=Faker&tagLine=KR1&platform=KR&queue=RANKED_SOLO_5x5&case={$case}&status={$status}")
            ->assertOk()
            ->assertJsonPath('player.riotId', 'Faker#KR1')
            ->assertJsonPath('status', $status)
            ->assertJsonMatchesDto(PlayerLookupData::class);
    })->with(['ranked', 'master', 'unranked', 'losingStreak'])->with(['ok', 'pending']);

    it('answers 404 for an unknown player and validates the query', function (): void {
        $this->getJson('/players/lookup?gameName=notfound&tagLine=LAN&platform=LA1&queue=RANKED_SOLO_5x5')
            ->assertNotFound()
            ->assertJsonPath('code', 'RIOT_ACCOUNT_NOT_FOUND')
            ->assertJsonMatchesDto(ErrorData::class);

        $this->getJson('/players/lookup')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gameName', 'tagLine', 'platform', 'queue']);
    });

    it('acknowledges actions with a flash', function (string $method, string $uri, array $body): void {
        $this->from('/dashboard')->{$method}($uri, $body)->assertRedirect()->assertSessionHas('success');
    })->with([
        'profile update' => ['patch', '/profile', ['name' => 'Nuevo nombre', 'locale' => 'es']],
        'widget sync' => ['post', '/widgets/'.WidgetFixtures::ID.'/sync', []],
        'widget delete' => ['delete', '/widgets/'.WidgetFixtures::ID, []],
        'token regenerate' => ['post', '/widgets/'.WidgetFixtures::ID.'/token', []],
    ]);

    it('validates actions with the request DTO', function (string $method, string $uri, array $fields): void {
        $this->from('/dashboard')->{$method}($uri, [])->assertRedirect('/dashboard')->assertSessionHasErrors($fields);
    })->with([
        'profile update' => ['patch', '/profile', ['name', 'locale']],
        'widget store' => ['post', '/widgets', ['name', 'gameName', 'tagLine', 'platform', 'templateSlug', 'queue']],
        'widget update' => ['put', '/widgets/'.WidgetFixtures::ID, ['name', 'gameName', 'tagLine', 'platform', 'templateSlug', 'queue']],
    ]);

    it('stores a widget and redirects to its editor', function (): void {
        $detail = WidgetFixtures::detail();

        $this->post('/widgets', [
            'name' => 'Mi widget',
            'gameName' => $detail->player->gameName,
            'tagLine' => $detail->player->tagLine,
            'platform' => $detail->player->platform->value,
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
