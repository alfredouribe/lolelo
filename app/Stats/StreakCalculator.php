<?php

declare(strict_types=1);

namespace App\Stats;

/** AC-003-12 streak: consecutive identical results, newest first, remakes skipped. */
final class StreakCalculator
{
    /**
     * @param  iterable<array{win: bool, remake: bool}>  $gamesNewestFirst
     * @return int +N wins in a row, -N losses in a row, 0 without games
     */
    public static function calculate(iterable $gamesNewestFirst): int
    {
        $streak = 0;

        foreach ($gamesNewestFirst as $game) {
            if ($game['remake']) {
                continue;
            }

            $step = $game['win'] ? 1 : -1;

            if ($streak !== 0 && ($streak > 0) !== ($step > 0)) {
                break;
            }

            $streak += $step;
        }

        return $streak;
    }
}
