<?php

declare(strict_types=1);

// specs/features/007–009 (custom code mode, CR-004).
return [
    // Global kill switch (AC-007-02). Off: no saving or previewing custom code, custom widgets render as disabled.
    'enabled' => (bool) env('CUSTOM_CODE_ENABLED', true),

    // Hosts allowed for images in custom code: `src` (008 url variables, 009 literal URLs) and CSS url().
    'image_hosts' => ['ddragon.leagueoflegends.com', 'raw.communitydragon.org'],

    // Size limits in bytes (AC-008-02, AC-009-09).
    'max_html_bytes' => 50 * 1024,
    'max_css_bytes' => 50 * 1024,

    // Example players of the editor preview (AC-007-08, CustomPreviewSample). Fictional; labels and
    // image URLs are built at request time in the widget's language (VariablesBuilder).
    'preview_samples' => [
        'ranked' => ['game_name' => 'Kaiser', 'tag_line' => 'LAN', 'level' => 342, 'icon_id' => 4568, 'tier' => 'PLATINUM', 'division' => 'II', 'lp' => 57, 'wins' => 120, 'losses' => 98, 'streak' => 3],
        'apex' => ['game_name' => 'Kaiser', 'tag_line' => 'LAN', 'level' => 611, 'icon_id' => 5367, 'tier' => 'CHALLENGER', 'division' => 'I', 'lp' => 1342, 'wins' => 402, 'losses' => 311, 'streak' => 5],
        'unranked' => ['game_name' => 'Kaiser', 'tag_line' => 'LAN', 'level' => 87, 'icon_id' => 29, 'tier' => null, 'division' => null, 'lp' => null, 'wins' => 0, 'losses' => 0, 'streak' => 0],
        'losing' => ['game_name' => 'Kaiser', 'tag_line' => 'LAN', 'level' => 342, 'icon_id' => 4568, 'tier' => 'GOLD', 'division' => 'IV', 'lp' => 3, 'wins' => 61, 'losses' => 74, 'streak' => -4],
    ],

    // widgets-preview limiter: requests per minute per user (BR-007-4).
    'preview_per_minute' => 60,
];
