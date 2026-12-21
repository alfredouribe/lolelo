<?php

declare(strict_types=1);

return [
    'flash' => [
        'created' => 'Widget created',
        'saved' => 'Changes saved',
        'deleted' => 'Widget deleted',
        'syncing' => 'Refreshing…',
        'sync_throttled' => 'Already refreshing, try again in :seconds s',
        'token_regenerated' => 'New URL generated',
        'saved_with_warnings' => '{1} Saved with :count warning: disallowed code was removed|[2,*] Saved with :count warnings: disallowed code was removed',
    ],
    'errors' => [
        'limit_reached' => 'You reached the limit of :max widgets. Delete one to create another.',
        'template' => 'That template is not available.',
        'custom_code_disabled' => 'Code mode is turned off for now. Your code is kept.',
    ],
];
