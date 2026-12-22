<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Data\Enums\TemplateSlug;
use Illuminate\Http\Response;

/**
 * CR-011: robots.txt, sitemap.xml and llms.txt from APP_URL, so the same build works in every
 * environment. Plain text/XML views, cached for an hour by browsers and proxies.
 */
final class SeoController
{
    /** Crawlers named explicitly so the policy toward AI crawlers is visible (all allowed on public pages). */
    public const AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Google-Extended', 'CCBot', 'Applebot-Extended'];

    /** App areas behind login (they redirect guests): kept out of indexes. */
    public const PRIVATE_PATHS = ['/dashboard', '/widgets', '/profile', '/auth/', '/players/', '/try/'];

    public function robots(): Response
    {
        return $this->text(view('seo.robots', [
            'base' => $this->base(),
            'crawlers' => self::AI_CRAWLERS,
            'private' => self::PRIVATE_PATHS,
        ])->render(), 'text/plain');
    }

    public function sitemap(): Response
    {
        return $this->text(view('seo.sitemap', [
            'base' => $this->base(),
            'updated' => '2026-12-21',
        ])->render(), 'application/xml');
    }

    public function llms(): Response
    {
        return $this->text(view('seo.llms', [
            'base' => $this->base(),
            'name' => (string) config('app.name'),
            'templates' => count(TemplateSlug::cases()),
        ])->render(), 'text/markdown');
    }

    private function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    private function text(string $body, string $type): Response
    {
        return response($body, 200, [
            'Content-Type' => $type.'; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
