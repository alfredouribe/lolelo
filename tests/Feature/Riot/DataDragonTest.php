<?php

declare(strict_types=1);

use App\Data\Enums\Tier;
use App\Support\Riot\DataDragon;
use Illuminate\Support\Facades\Http;

it('uses the first version of versions.json and caches it (AC-003-13)', function (): void {
    Http::fake(['ddragon.leagueoflegends.com/api/versions.json' => Http::response(['16.24.1', '16.23.1'])]);

    expect(app(DataDragon::class)->version())->toBe('16.24.1')
        ->and(app(DataDragon::class)->profileIconUrl(29))->toBe('https://ddragon.leagueoflegends.com/cdn/16.24.1/img/profileicon/29.png');

    Http::assertSentCount(1);
});

it('falls back to the last known version, then to config', function (): void {
    Http::fake(['*' => Http::response([], 500)]);
    config(['riot.ddragon_fallback_version' => '15.1.1']);

    expect(app(DataDragon::class)->version())->toBe('15.1.1');

    cache()->forever('ddragon:version:last', '16.20.1');
    expect(app(DataDragon::class)->version())->toBe('16.20.1');
});

it('builds CommunityDragon emblem URLs', function (): void {
    expect(app(DataDragon::class)->emblemUrl(Tier::Grandmaster))->toEndWith('/ranked-mini-crests/grandmaster.svg');
});
