<?php

declare(strict_types=1);

namespace App\Data\Fixtures;

use App\CustomCode\CodeStarters;
use App\CustomCode\CompileCustomCode;
use App\CustomCode\HtmlPolicy;
use App\Data\CustomCode\CodeRevisionData;
use App\Data\CustomCode\CodeRevisionSummaryData;
use App\Data\CustomCode\CodeStarterData;
use App\Data\Enums\FontFamily;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\TextAlign;
use App\Data\Enums\WidgetField;
use App\Data\Enums\WidgetMode;
use App\Data\Enums\WidgetSize;
use App\Data\Enums\WidgetStatus;
use App\Data\Render\RenderBrandData;
use App\Data\Render\WidgetRenderData;
use App\Data\Widgets\DashboardPageData;
use App\Data\Widgets\WidgetDetailData;
use App\Data\Widgets\WidgetFormPageData;
use App\Data\Widgets\WidgetOptionsData;
use App\Data\Widgets\WidgetSummaryData;
use App\TemplateEngine\Docs;
use App\TemplateEngine\TemplateEngine;
use Carbon\CarbonImmutable;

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
            mode: WidgetMode::Template,
            templateSlug: TemplateSlug::CompactLine,
            player: PlayerFixtures::kaiser(),
            queue: Queue::RankedSolo,
            config: TemplateFixtures::defaultConfig(TemplateSlug::CompactLine),
            customHtml: null,
            customCss: null,
            codeRevision: 0,
            isActive: true,
            publicUrl: self::publicUrl(),
            createdAt: '2026-11-10T02:30:00Z',
            updatedAt: '2026-11-14T22:05:00Z',
        );
    }

    /** @return list<WidgetSummaryData> */
    public static function summaries(): array
    {
        return [
            new WidgetSummaryData(
                id: self::ID,
                name: 'Overlay principal',
                mode: WidgetMode::Template,
                templateSlug: TemplateSlug::CompactLine,
                templateName: 'Línea compacta',
                player: PlayerFixtures::kaiser(),
                queue: Queue::RankedSolo,
                isActive: true,
                publicUrl: self::publicUrl(),
                lastViewedAt: '2026-11-15T18:29:30Z',
                updatedAt: '2026-11-14T22:05:00Z',
            ),
            new WidgetSummaryData(
                id: '1f0d2c3b-4a59-4e6f-8a7b-9c0d1e2f3a4b',
                name: 'Tarjeta Flex',
                mode: WidgetMode::Template,
                templateSlug: TemplateSlug::Card,
                templateName: 'Tarjeta',
                player: PlayerFixtures::kaiser(),
                queue: Queue::RankedFlex,
                isActive: true,
                publicUrl: self::publicUrl('Aa1Bb2Cc3Dd4Ee5Ff6Gg7Hh8Ii9Jj0Kk'),
                lastViewedAt: null,
                updatedAt: '2026-11-12T19:00:00Z',
            ),
            new WidgetSummaryData(
                id: '7e6d5c4b-3a29-4180-9f8e-7d6c5b4a3921',
                name: 'Smurf (pausado)',
                mode: WidgetMode::Template,
                templateSlug: TemplateSlug::BadgeOnly,
                templateName: 'Solo emblema',
                player: PlayerFixtures::smurf(),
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
            platforms: SharedFixtures::platforms(),
            defaultPlatform: Platform::LA1,
            options: self::options(),
            limits: SharedFixtures::limits(),
            customCodeEnabled: true,
            starters: CodeStarters::all(self::starterNames()),
            revisions: [],
            templateVariables: Docs::variables(),
            templateFilters: Docs::filters(),
        );
    }

    /** A code-mode widget (007): ?mode=custom on the stub edit page. */
    public static function customDetail(): WidgetDetailData
    {
        $detail = self::detail();
        $detail->name = 'Mi widget de código';
        $detail->mode = WidgetMode::Custom;
        $detail->templateSlug = null;
        $detail->customHtml = self::starter()->html;
        $detail->customCss = self::starter()->css;
        $detail->codeRevision = 3;

        return $detail;
    }

    /** @return list<CodeRevisionSummaryData> */
    public static function revisions(): array
    {
        return [
            new CodeRevisionSummaryData(id: 3, createdAt: '2026-11-14T22:05:00Z', sizeBytes: 1840),
            new CodeRevisionSummaryData(id: 2, createdAt: '2026-11-13T20:41:00Z', sizeBytes: 1712),
            new CodeRevisionSummaryData(id: 1, createdAt: '2026-11-12T19:00:00Z', sizeBytes: 1650),
        ];
    }

    public static function revision(int $id): CodeRevisionData
    {
        $starter = self::starter();

        return new CodeRevisionData(
            id: $id,
            createdAt: '2026-11-1'.(1 + $id).'T20:00:00Z',
            html: $starter->html,
            css: $starter->css,
        );
    }

    private static function starter(): CodeStarterData
    {
        return CodeStarters::all(self::starterNames())[0];
    }

    private static function starterFor(TemplateSlug $slug): CodeStarterData
    {
        foreach (CodeStarters::all(self::starterNames()) as $starter) {
            if ($starter->slug === $slug) {
                return $starter;
            }
        }

        return self::starter();
    }

    /** @return array<string, string> */
    private static function starterNames(): array
    {
        $names = [];
        foreach (TemplateFixtures::all() as $template) {
            $names[$template->slug->value] = $template->name;
        }

        return $names;
    }

    public static function editPage(): WidgetFormPageData
    {
        $page = self::createPage();
        $page->widget = self::detail();

        return $page;
    }

    public static function customEditPage(): WidgetFormPageData
    {
        $page = self::createPage();
        $page->widget = self::customDetail();
        $page->revisions = self::revisions();

        return $page;
    }

    public static function dashboard(): DashboardPageData
    {
        return new DashboardPageData(
            widgets: self::summaries(),
            limits: SharedFixtures::limits(),
        );
    }

    /** Empty state: new user without widgets. */
    public static function emptyDashboard(): DashboardPageData
    {
        return new DashboardPageData(
            widgets: [],
            limits: SharedFixtures::limits(widgets: 0),
        );
    }

    public static function render(WidgetStatus $status = WidgetStatus::Ok, TemplateSlug $slug = TemplateSlug::CompactLine): WidgetRenderData
    {
        $hasData = ! in_array($status, [WidgetStatus::Pending, WidgetStatus::Disabled], true);

        return new WidgetRenderData(
            templateSlug: $slug,
            templateVersion: 1,
            config: TemplateFixtures::defaultConfig($slug),
            status: $status,
            variables: $hasData ? VariablesFixtures::ranked() : null,
            pollIntervalSeconds: match ($status) {
                WidgetStatus::Pending => 5,
                WidgetStatus::Disabled => 300,
                default => 45,
            },
            serverTime: SharedFixtures::NOW,
            brand: RenderBrandData::fromConfig(),
        );
    }

    /**
     * A custom-code widget on the render domain (stub ?custom=1, AC-009-12/16): the compact-line
     * starter plus hostile payloads, compiled and rendered like the real thing (the sanitizer
     * removes the payloads; the sandbox would stop them anyway).
     */
    public static function customRender(WidgetStatus $status = WidgetStatus::Ok, bool $withCss = true, ?TemplateSlug $starter = null): WidgetRenderData
    {
        $code = $starter !== null ? self::starterFor($starter) : self::starter();
        $hostile = '<img src="x" onerror="alert(1)"><script>alert(2)</script><a href="javascript:alert(3)">x</a>'
            .'<img src="https://evil.example/pixel.png"><svg onload="alert(4)"></svg>'
            .'<div style="background:url(https://evil.example/bg.png)">bg</div>'
            // Allowed: a small raster data: image (UrlPolicy), painted under the custom CSP.
            .'<img class="dot" alt="" src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=">';
        $css = $code->css."\n@import url(https://evil.example/a.css);\n.line{background-image:url(https://evil.example/c.png)}";

        $compiled = (new CompileCustomCode)->handle($code->html.($starter !== null ? '' : $hostile), $starter !== null ? $code->css : $css);
        $hasData = ! in_array($status, [WidgetStatus::Pending, WidgetStatus::Disabled], true);
        $html = $hasData && $compiled->template !== null
            ? (new HtmlPolicy)->sanitize((new TemplateEngine)->render($compiled->template, VariablesFixtures::ranked(), Locale::Es, CarbonImmutable::parse(SharedFixtures::NOW)))
            : null;

        $data = self::render($status);
        $data->templateSlug = null;
        $data->templateVersion = 3;
        $data->customHtml = $html;
        $data->customCss = $withCss ? $compiled->css : null;
        $data->customHash = $html !== null ? sha1($html) : null;

        return $data;
    }
}
