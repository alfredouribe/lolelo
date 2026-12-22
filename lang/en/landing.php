<?php

declare(strict_types=1);

// Server-side landing texts (meta tags, <noscript>), AC-006-09. Final copy: Q-006-2.
return [
    'meta_title' => 'Your LoL rank in OBS, in a minute',
    'meta_description' => 'League of Legends rank widgets for OBS and Streamlabs: type your Riot ID, pick a design and paste the URL. They update themselves and are free.',
    'noscript' => 'Enable JavaScript to try the widget with your Riot ID.',
    // CR-011: legal pages meta, and the FAQ for JSON-LD. Same text as resources/js/i18n (FaqSyncTest).
    'legal_title_terms' => 'Terms and conditions',
    'legal_title_privacy' => 'Privacy notice',
    'legal_description_terms' => 'Terms of use of :app, League of Legends rank widgets for OBS and Streamlabs.',
    'legal_description_privacy' => 'What data :app processes, why, and how to exercise your rights or delete your account.',
    'app_description' => 'League of Legends rank widgets for OBS and Streamlabs that update themselves. 14 designs, a code mode with HTML and CSS, no Riot account linking.',
    'faq' => [
        ['How do I add it to OBS?', 'Create your widget, copy its URL and add a “Browser” source with that URL in OBS. The editor tells you the exact size.'],
        ['Is it free?', 'Yes. Creating and using rank widgets is free.'],
        ['Is it official from Riot?', 'No. :app is not endorsed by Riot Games; it uses Riot Games’ public API under its developer policies.'],
    ],
];
