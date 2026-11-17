<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Shared\AuthData;
use App\Data\Shared\AuthUserData;
use App\Data\Shared\FlashData;
use App\Data\Shared\LimitsData;
use App\Data\Shared\PlatformOptionData;
use App\Data\Shared\SharedPropsData;

/**
 * Example contract data for stub routes (APP_STUBS=true) and contract tests.
 * See specs/decisions.md D-14. Owned by the orchestrator.
 */
final class SharedFixtures
{
    public const DDRAGON_VERSION = '16.22.1';

    public const NOW = '2026-11-15T18:30:00Z';

    public static function authUser(): AuthUserData
    {
        return new AuthUserData(
            id: 1,
            name: 'Streamer Demo',
            email: 'demo@example.com',
            avatarUrl: 'https://lh3.googleusercontent.com/a/demo-avatar',
            locale: Locale::Es,
        );
    }

    public static function shared(bool $guest = false): SharedPropsData
    {
        return new SharedPropsData(
            appName: '[NOMBRE_PRODUCTO]',
            locale: Locale::Es,
            auth: new AuthData(user: $guest ? null : self::authUser()),
            flash: new FlashData(success: null, error: null),
            stubs: true,
        );
    }

    /** @return list<PlatformOptionData> */
    public static function platforms(): array
    {
        $labels = [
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
        ];

        return array_map(
            fn (Platform $p) => new PlatformOptionData($p, $labels[$p->value], $p->region()),
            Platform::cases(),
        );
    }

    public static function limits(int $widgets = 3, int $accounts = 2): LimitsData
    {
        return new LimitsData(
            maxWidgets: 20,
            maxRiotAccounts: 10,
            widgetsCount: $widgets,
            riotAccountsCount: $accounts,
        );
    }

    public static function iconUrl(int $iconId): string
    {
        return 'https://ddragon.leagueoflegends.com/cdn/'.self::DDRAGON_VERSION."/img/profileicon/{$iconId}.png";
    }

    public static function emblemUrl(string $tier): string
    {
        return 'https://raw.communitydragon.org/latest/plugins/rcp-fe-lol-static-assets/global/default/images/ranked-emblem/emblem-'.strtolower($tier).'.png';
    }
}
