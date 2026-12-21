<?php

declare(strict_types=1);

return [
    'tiers' => [
        'IRON' => 'Hierro',
        'BRONZE' => 'Bronce',
        'SILVER' => 'Plata',
        'GOLD' => 'Oro',
        'PLATINUM' => 'Platino',
        'EMERALD' => 'Esmeralda',
        'DIAMOND' => 'Diamante',
        'MASTER' => 'Maestro',
        'GRANDMASTER' => 'Gran Maestro',
        'CHALLENGER' => 'Retador',
    ],
    'platforms' => [
        'LA1' => 'Latinoamérica Norte (LA1)',
        'LA2' => 'Latinoamérica Sur (LA2)',
        'NA1' => 'Norteamérica (NA1)',
        'BR1' => 'Brasil (BR1)',
        'EUW1' => 'Europa Oeste (EUW1)',
        'EUN1' => 'Europa Nórdica y Este (EUN1)',
        'TR1' => 'Turquía (TR1)',
        'RU' => 'Rusia (RU)',
        'ME1' => 'Medio Oriente (ME1)',
        'KR' => 'Corea (KR)',
        'JP1' => 'Japón (JP1)',
        'OC1' => 'Oceanía (OC1)',
        'SG2' => 'Sudeste Asiático (SG2)',
        'TW2' => 'Taiwán (TW2)',
        'VN2' => 'Vietnam (VN2)',
    ],
    'unranked' => 'Sin clasificar',
    'queues' => [
        'RANKED_SOLO_5x5' => 'Solo/Dúo',
        'RANKED_FLEX_SR' => 'Flexible',
    ],
    'errors' => [
        'not_found' => 'No encontramos la cuenta :riotId',
        'no_summoner' => 'Esa cuenta no tiene invocador en :platform',
        'unavailable' => 'Riot no responde, intenta en unos minutos',
        'rate_limited' => 'Riot está saturado, intenta en :seconds s',
        'too_many_lookups' => 'Demasiadas búsquedas, espera :seconds s',
        'not_found_on' => 'No encontramos :riotId en :platform',
        'too_many_tries' => 'Hiciste muchas pruebas, espera :seconds s',
    ],
];
