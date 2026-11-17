<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\Data\Enums\FontFamily;
use App\Data\Enums\Locale;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
use App\Data\Enums\WidgetSize;
use App\Data\Enums\WidgetStatus;
use App\Data\Render\WidgetRenderData;
use App\Data\Widgets\DashboardPageData;
use App\Data\Widgets\WidgetDetailData;
use App\Data\Widgets\WidgetFormPageData;
use App\Data\Widgets\WidgetOptionsData;
use App\Data\Widgets\WidgetSummaryData;

final class WidgetFixtures
{
    public const ID = '9b2c6f0e-3a51-4d8e-9f4b-2a7c1e5d8f10';

    public const TOKEN = 'Xk3pQ9vLm2Rt7Yw8Za1Bc4De5Fg6Hj0N';

    public static function publicUrl(string $token = self::TOKEN): string
    {
        return "https://render.lolelo.test/w/{$token}";
    }

    public static function detail(): WidgetDetailData
    {
        return new WidgetDetailData(
            id: self::ID,
            name: 'Overlay principal',
            templateSlug: TemplateSlug::CompactLine,
            riotAccountId: 1,
            queue: Queue::RankedSolo,
            config: TemplateFixtures::defaultConfig(TemplateSlug::CompactLine),
            isActive: true,
            publicUrl: self::publicUrl(),
            createdAt: '2026-11-10T02:30:00Z',
            updatedAt: '2026-11-14T22:05:00Z',
        );
    }

    /** @return list<WidgetSummaryData> */
    public static function summaries(): array
    {
        $accounts = RiotAccountFixtures::summaries();

        return [
            new WidgetSummaryData(
                id: self::ID,
                name: 'Overlay principal',
                templateSlug: TemplateSlug::CompactLine,
                templateName: 'Línea compacta',
                riotAccount: $accounts[0],
                queue: Queue::RankedSolo,
                isActive: true,
                publicUrl: self::publicUrl(),
                lastViewedAt: '2026-11-15T18:29:30Z',
                updatedAt: '2026-11-14T22:05:00Z',
            ),
            new WidgetSummaryData(
                id: '1f0d2c3b-4a59-4e6f-8a7b-9c0d1e2f3a4b',
                name: 'Tarjeta Flex',
                templateSlug: TemplateSlug::Card,
                templateName: 'Tarjeta',
                riotAccount: $accounts[0],
                queue: Queue::RankedFlex,
                isActive: true,
                publicUrl: self::publicUrl('Aa1Bb2Cc3Dd4Ee5Ff6Gg7Hh8Ii9Jj0Kk'),
                lastViewedAt: null,
                updatedAt: '2026-11-12T19:00:00Z',
            ),
            new WidgetSummaryData(
                id: '7e6d5c4b-3a29-4180-9f8e-7d6c5b4a3921',
                name: 'Smurf (pausado)',
                templateSlug: TemplateSlug::BadgeOnly,
                templateName: 'Solo emblema',
                riotAccount: $accounts[1],
                queue: Queue::RankedSolo,
                isActive: false,
                publicUrl: self::publicUrl('Zz9Yy8Xx7Ww6Vv5Uu4Tt3Ss2Rr1Qq0Pp'),
                lastViewedAt: '2026-11-01T03:00:00Z',
                updatedAt: '2026-11-01T03:10:00Z',
            ),
        ];
    }

    public static function options(): WidgetOptionsData
    {
        return new WidgetOptionsData(
            queues: Queue::cases(),
            fields: WidgetField::cases(),
            fonts: FontFamily::cases(),
            sizes: WidgetSize::cases(),
            aligns: TextAlign::cases(),
            locales: Locale::cases(),
        );
    }

    public static function createPage(): WidgetFormPageData
    {
        return new WidgetFormPageData(
            widget: null,
            templates: TemplateFixtures::all(),
            riotAccounts: RiotAccountFixtures::summaries(),
            options: self::options(),
            limits: SharedFixtures::limits(),
        );
    }

    public static function editPage(): WidgetFormPageData
    {
        $page = self::createPage();
        $page->widget = self::detail();

        return $page;
    }

    public static function dashboard(): DashboardPageData
    {
        return new DashboardPageData(
            widgets: self::summaries(),
            riotAccounts: RiotAccountFixtures::summaries(),
            limits: SharedFixtures::limits(),
        );
    }

    /** Empty state: new user without accounts nor widgets. */
    public static function emptyDashboard(): DashboardPageData
    {
        return new DashboardPageData(
            widgets: [],
            riotAccounts: [],
            limits: SharedFixtures::limits(widgets: 0, accounts: 0),
        );
    }

    public static function render(WidgetStatus $status = WidgetStatus::Ok): WidgetRenderData
    {
        $hasData = ! in_array($status, [WidgetStatus::Pending, WidgetStatus::Disabled], true);

        return new WidgetRenderData(
            templateSlug: TemplateSlug::CompactLine,
            templateVersion: 1,
            config: TemplateFixtures::defaultConfig(TemplateSlug::CompactLine),
            status: $status,
            variables: $hasData ? VariablesFixtures::ranked() : null,
            pollIntervalSeconds: match ($status) {
                WidgetStatus::Pending => 5,
                WidgetStatus::Disabled => 300,
                default => 45,
            },
            serverTime: SharedFixtures::NOW,
        );
    }
}
