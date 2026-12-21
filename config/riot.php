<?php

declare(strict_types=1);

// specs/features/003-riot-data-sync/plan.md
return [
    'api_key' => env('RIOT_API_KEY'),

    // HTTP timeout per Riot call, seconds (AC-003-07).
    'timeout' => (int) env('RIOT_TIMEOUT', 5),

    // Logical TTL of stats:{…} entries, seconds (AC-003-03): a player with a widget viewed
    // in the last `active_window` seconds is refreshed every `ttl.active`, otherwise `ttl.idle`.
    'ttl' => ['active' => 60, 'idle' => 600],
    'active_window' => 300,

    // Physical TTL: stale entries are still served for this long (AC-003-04).
    'stale_physical_ttl' => 86400,

    // Riot ID → puuid resolution cache (players.lookup, try.preview), seconds.
    'account_cache_ttl' => 600,

    'ddragon_fallback_version' => env('RIOT_DDRAGON_FALLBACK_VERSION', '16.22.1'),
    'ddragon_version_ttl' => 21600,

    // match-v5 ids requested per queue per sync, and details downloaded per sync.
    'match_ids_count' => 20,
    'match_details_per_sync' => 10,

    // Used until Riot's X-App-Rate-Limit header has been seen (dev key limits).
    'default_app_limits' => env('RIOT_APP_LIMITS', '20:1,100:120'),

    // Retention (AC-003-15).
    'snapshots_retention_days' => 90,
    'match_results_per_queue' => 100,
    'players_retention_days' => 30,
];
