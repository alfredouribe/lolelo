<?php

declare(strict_types=1);

// Server-side landing texts (meta tags, <noscript>), AC-006-09. Final copy: Q-006-2.
return [
    'meta_title' => 'Tu rango de LoL en OBS, en un minuto',
    'meta_description' => 'Widgets de rango de League of Legends para OBS y Streamlabs: escribe tu Riot ID, elige un diseño y pega la URL. Se actualizan solos y son gratis.',
    'noscript' => 'Activa JavaScript para probar el widget con tu Riot ID.',
    // CR-011: legal pages meta, and the FAQ for JSON-LD. Same text as resources/js/i18n (FaqSyncTest).
    'legal_title_terms' => 'Términos y condiciones',
    'legal_title_privacy' => 'Aviso de privacidad',
    'legal_description_terms' => 'Términos y condiciones de uso de :app, widgets de rango de League of Legends para OBS y Streamlabs.',
    'legal_description_privacy' => 'Qué datos trata :app, para qué y cómo ejercer tus derechos ARCO o borrar tu cuenta.',
    'app_description' => 'Widgets de rango de League of Legends para OBS y Streamlabs que se actualizan solos. 14 diseños, modo código con HTML y CSS, sin vincular tu cuenta de Riot.',
    'faq' => [
        ['¿Cómo lo pongo en OBS?', 'Crea tu widget, copia su URL y en OBS añade una fuente «Navegador» con esa URL. El editor te dice el tamaño exacto.'],
        ['¿Es gratis?', 'Sí. Crear y usar widgets de rango es gratis.'],
        ['¿Es oficial de Riot?', 'No. :app no está respaldado por Riot Games; usa la API pública de Riot Games conforme a sus políticas para desarrolladores.'],
    ],
];
