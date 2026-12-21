<?php

declare(strict_types=1);

return [
    'tiers' => [
        'IRON' => 'Iron',
        'BRONZE' => 'Bronze',
        'SILVER' => 'Silver',
        'GOLD' => 'Gold',
        'PLATINUM' => 'Platinum',
        'EMERALD' => 'Emerald',
        'DIAMOND' => 'Diamond',
        'MASTER' => 'Master',
        'GRANDMASTER' => 'Grandmaster',
        'CHALLENGER' => 'Challenger',
    ],
    'platforms' => [
        'LA1' => 'Latin America North (LA1)',
        'LA2' => 'Latin America South (LA2)',
        'NA1' => 'North America (NA1)',
        'BR1' => 'Brazil (BR1)',
        'EUW1' => 'Europe West (EUW1)',
        'EUN1' => 'Europe Nordic & East (EUN1)',
        'TR1' => 'Turkey (TR1)',
        'RU' => 'Russia (RU)',
        'ME1' => 'Middle East (ME1)',
        'KR' => 'Korea (KR)',
        'JP1' => 'Japan (JP1)',
        'OC1' => 'Oceania (OC1)',
        'SG2' => 'Southeast Asia (SG2)',
        'TW2' => 'Taiwan (TW2)',
        'VN2' => 'Vietnam (VN2)',
    ],
    'unranked' => 'Unranked',
    'queues' => [
        'RANKED_SOLO_5x5' => 'Solo/Duo',
        'RANKED_FLEX_SR' => 'Flex',
    ],
    'errors' => [
        'not_found' => "We couldn't find the account :riotId",
        'no_summoner' => 'That account has no summoner on :platform',
        'unavailable' => 'Riot is not responding, try again in a few minutes',
        'rate_limited' => 'Riot is busy, try again in :seconds s',
        'too_many_lookups' => 'Too many searches, wait :seconds s',
        'not_found_on' => 'We could not find :riotId on :platform',
        'too_many_tries' => 'Too many tries, wait :seconds s',
    ],
];
