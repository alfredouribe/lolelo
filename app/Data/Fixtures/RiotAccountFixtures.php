<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\Platform;
use App\Data\Riot\RiotAccountData;
use App\Data\Riot\RiotAccountsPageData;
use App\Data\Riot\RiotAccountSummaryData;
use App\Data\Riot\RiotAccountVerificationData;

final class RiotAccountFixtures
{
    public static function verified(): RiotAccountData
    {
        return new RiotAccountData(
            id: 1,
            gameName: 'Kaiser',
            tagLine: 'LAN',
            riotId: 'Kaiser#LAN',
            platform: Platform::LA1,
            region: Platform::LA1->region(),
            level: 342,
            iconUrl: SharedFixtures::iconUrl(4568),
            verifiedAt: '2026-11-10T02:14:00Z',
            verification: null,
            canVerify: true,
            lastSyncedAt: SharedFixtures::NOW,
            lastSyncError: null,
            widgetsCount: 2,
        );
    }

    public static function unverified(): RiotAccountData
    {
        return new RiotAccountData(
            id: 2,
            gameName: 'KaiserSmurf',
            tagLine: 'LAS',
            riotId: 'KaiserSmurf#LAS',
            platform: Platform::LA2,
            region: Platform::LA2->region(),
            level: 87,
            iconUrl: SharedFixtures::iconUrl(1),
            verifiedAt: null,
            verification: null,
            canVerify: true,
            lastSyncedAt: '2026-11-15T17:02:00Z',
            lastSyncError: null,
            widgetsCount: 1,
        );
    }

    public static function pendingVerification(): RiotAccountData
    {
        $a = self::unverified();
        $a->id = 3;
        $a->gameName = 'KaiserNA';
        $a->tagLine = 'NA1';
        $a->riotId = 'KaiserNA#NA1';
        $a->platform = Platform::NA1;
        $a->region = Platform::NA1->region();
        $a->widgetsCount = 0;
        $a->verification = new RiotAccountVerificationData(
            iconId: 7,
            iconUrl: SharedFixtures::iconUrl(7),
            requestedAt: '2026-11-15T18:20:00Z',
            expiresAt: '2026-11-15T18:50:00Z',
        );

        return $a;
    }

    /** @return list<RiotAccountData> */
    public static function all(): array
    {
        return [self::verified(), self::unverified(), self::pendingVerification()];
    }

    /** @return list<RiotAccountSummaryData> */
    public static function summaries(): array
    {
        return array_map(
            fn (RiotAccountData $a) => self::summary($a),
            self::all(),
        );
    }

    public static function summary(RiotAccountData $a): RiotAccountSummaryData
    {
        return new RiotAccountSummaryData(
            id: $a->id,
            riotId: $a->riotId,
            platform: $a->platform,
            verified: $a->verifiedAt !== null,
            iconUrl: $a->iconUrl,
        );
    }

    public static function page(): RiotAccountsPageData
    {
        return new RiotAccountsPageData(
            accounts: self::all(),
            platforms: SharedFixtures::platforms(),
            limits: SharedFixtures::limits(widgets: 3, accounts: 3),
        );
    }

    /** Empty state for the accounts page. */
    public static function emptyPage(): RiotAccountsPageData
    {
        return new RiotAccountsPageData(
            accounts: [],
            platforms: SharedFixtures::platforms(),
            limits: SharedFixtures::limits(widgets: 0, accounts: 0),
        );
    }
}
