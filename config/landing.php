<?php

declare(strict_types=1);

// specs/features/006-landing-preview/plan.md
return [
    // Static demo player for the template showcase (LandingPageData.sampleVariables). Fictional:
    // never a real account. Labels and image URLs are built at request time (VariablesBuilder).
    'sample' => [
        'game_name' => 'Kaiser',
        'tag_line' => 'LAN',
        'level' => 342,
        'icon_id' => 4568,
        'tier' => 'PLATINUM',
        'division' => 'II',
        'lp' => 57,
        'wins' => 120,
        'losses' => 98,
        'streak' => 3,
    ],

    // try.preview (AC-006-04): Riot stats cache and total time budget.
    'try_stats_ttl' => 300,
    'try_timeout_seconds' => 6,

    // BR-006-3: refuse try.preview when less than this share of a Riot window is left.
    'riot_reserve' => 0.2,
];
