<?php

declare(strict_types=1);

use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use App\Stats\CachedStats;
use App\Stats\VariablesBuilder;

beforeEach(fn () => cache()->forever('ddragon:version', '16.22.1'));

function stats(array $overrides = []): CachedStats
{
    return CachedStats::fromArray([
        'fresh_until' => 0, 'synced_at' => '2026-11-15T18:30:00Z', 'game_name' => 'Kaiser', 'tag_line' => 'LAN',
        'level' => 342, 'icon_id' => 4568, 'tier' => 'PLATINUM', 'division' => 'II', 'lp' => 57,
        'wins' => 120, 'losses' => 98, 'streak' => 3, ...$overrides,
    ]);
}

it('builds the ranked variables like the contract fixture (AC-003-12)', function (): void {
    $vars = app(VariablesBuilder::class)->build(stats(), Queue::RankedSolo, Locale::Es);

    expect($vars->toArray())->toMatchArray([
        'summoner_name' => 'Kaiser',
        'riot_id' => 'Kaiser#LAN',
        'icon_url' => 'https://ddragon.leagueoflegends.com/cdn/16.22.1/img/profileicon/4568.png',
        'tier' => 'PLATINUM',
        'division' => 'II',
        'lp' => 57,
        'rank_label' => 'Platino II',
        'games' => 218,
        'winrate' => 55.0,
        'queue_label' => 'Solo/Dúo',
        'streak' => 3,
        'streak_type' => 'win',
        'session_wins' => null,
        'updated_at' => '2026-11-15T18:30:00Z',
    ]);
});

it('localizes labels', function (Locale $locale, Queue $queue, string $rank, string $queueLabel): void {
    $vars = app(VariablesBuilder::class)->build(stats(), $queue, $locale);

    expect($vars->rank_label)->toBe($rank)->and($vars->queue_label)->toBe($queueLabel);
})->with([
    [Locale::Es, Queue::RankedFlex, 'Platino II', 'Flexible'],
    [Locale::En, Queue::RankedSolo, 'Platinum II', 'Solo/Duo'],
    [Locale::En, Queue::RankedFlex, 'Platinum II', 'Flex'],
]);

it('drops the division for Master+', function (string $tier, string $label): void {
    $vars = app(VariablesBuilder::class)->build(stats(['tier' => $tier, 'division' => 'I', 'lp' => 812]), Queue::RankedSolo, Locale::Es);

    expect($vars->division)->toBeNull()->and($vars->rank_label)->toBe($label)->and($vars->lp)->toBe(812);
})->with([['MASTER', 'Maestro'], ['GRANDMASTER', 'Gran Maestro'], ['CHALLENGER', 'Retador']]);

it('handles unranked players with no games', function (): void {
    $vars = app(VariablesBuilder::class)->build(
        stats(['tier' => null, 'division' => null, 'lp' => null, 'wins' => 0, 'losses' => 0, 'streak' => 0]),
        Queue::RankedSolo,
        Locale::Es,
    );

    expect($vars->tier)->toBeNull()
        ->and($vars->rank_label)->toBe('Sin clasificar')
        ->and($vars->emblem_url)->toBeNull()
        ->and($vars->lp)->toBeNull()
        ->and($vars->winrate)->toBeNull()
        ->and($vars->streak_type)->toBeNull();
});

it('marks losing streaks and treats unknown tiers as unranked', function (): void {
    $vars = app(VariablesBuilder::class)->build(stats(['streak' => -2, 'tier' => 'MYTHIC']), Queue::RankedSolo, Locale::En);

    expect($vars->streak_type?->value)->toBe('loss')->and($vars->tier)->toBeNull()->and($vars->rank_label)->toBe('Unranked');
});
