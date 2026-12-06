<?php

declare(strict_types=1);

use App\Data\Fixtures\SharedFixtures;
use App\Data\Shared\AuthUserData;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\ContractAssertions;
use Tests\TestCase;

uses(TestCase::class);

$valid = fn (): array => SharedFixtures::authUser()->toArray();

it('accepts a payload identical to the DTO', function () use ($valid): void {
    ContractAssertions::assertMatchesDto(AuthUserData::class, $valid(), 'user');
    expect(true)->toBeTrue();
});

it('rejects drift', function (Closure $mutate) use ($valid): void {
    ContractAssertions::assertMatchesDto(AuthUserData::class, $mutate($valid()), 'user');
})->with([
    'extra key' => fn (array $p) => [...$p, 'puuid' => 'leak'],
    'missing nullable key' => fn (array $p) => array_diff_key($p, ['avatarUrl' => true]),
    'snake_case key' => fn (array $p) => [...array_diff_key($p, ['avatarUrl' => true]), 'avatar_url' => $p['avatarUrl']],
    'wrong enum value' => fn (array $p) => [...$p, 'locale' => 'fr'],
])->throws(AssertionFailedError::class);
