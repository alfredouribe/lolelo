<?php

declare(strict_types=1);

return [

    /*
     * CR-011: server-side rendering of the public pages (App\Inertia\PublicPagesSsrGateway).
     * The SSR process is `php artisan inertia:start-ssr` (deploy/supervisor/lolelo-ssr.conf).
     * Without the bundle (bootstrap/ssr) or without the process, pages render in the browser.
     */
    'ssr' => [
        'enabled' => (bool) env('INERTIA_SSR_ENABLED', true),
        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),
        'ensure_bundle_exists' => (bool) env('INERTIA_SSR_ENSURE_BUNDLE_EXISTS', true),
        'connect_timeout' => (float) env('INERTIA_SSR_CONNECT_TIMEOUT', 0.5),
        'timeout' => (float) env('INERTIA_SSR_TIMEOUT', 2),
    ],

    'ensure_pages_exist' => false,

    'page_paths' => [
        resource_path('js/Pages'),
    ],

    'page_extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],

    'use_script_element_for_initial_page' => (bool) env('INERTIA_USE_SCRIPT_ELEMENT_FOR_INITIAL_PAGE', false),

    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [
            resource_path('js/Pages'),
        ],
        'page_extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],

    'history' => [
        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', false),
    ],

];
