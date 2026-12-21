<?php

declare(strict_types=1);

use App\Stats\StreakCalculator;

$g = fn (string $results): array => array_map(
    fn (string $c): array => ['win' => $c === 'W', 'remake' => $c === 'R'],
    str_split($results),
);

it('computes the signed streak newest first (AC-003-12)', function (string $games, int $expected) use ($g): void {
    expect(StreakCalculator::calculate($games === '' ? [] : $g($games)))->toBe($expected);
})->with([
    'no games' => ['', 0],
    'one win' => ['W', 1],
    'three wins then a loss' => ['WWWL', 3],
    'two losses then wins' => ['LLWW', -2],
    'alternating' => ['WLWL', 1],
    'remakes are skipped' => ['WRWRWL', 3],
    'leading remake' => ['RLLW', -2],
    'only remakes' => ['RRR', 0],
]);
