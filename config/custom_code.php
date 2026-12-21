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
];
