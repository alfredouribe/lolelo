<?php

declare(strict_types=1);

use App\Data\Enums\TemplateSlug;
use App\Data\Fixtures\TemplateFixtures;

/** A valid WidgetUpsertData payload (Kaiser#LAN on LA1, compact-line defaults). */
function widgetPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'name' => 'Overlay principal',
        'gameName' => 'Kaiser',
        'tagLine' => 'LAN',
        'platform' => 'LA1',
        'templateSlug' => TemplateSlug::CompactLine->value,
        'queue' => 'RANKED_SOLO_5x5',
        'config' => json_decode(TemplateFixtures::defaultConfig(TemplateSlug::CompactLine)->toJson(), true),
        'isActive' => true,
    ], $overrides);
}
