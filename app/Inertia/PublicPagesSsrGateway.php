<?php

declare(strict_types=1);

namespace App\Inertia;

use Exception;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Http;
use Inertia\Ssr\HttpGateway;
use Inertia\Ssr\Response;

/**
 * CR-011: SSR only for the public pages (crawlers, link previews, LCP). The panel and the editor
 * stay client-rendered. Short timeouts: when the SSR process is down or slow, Inertia falls back to
 * a client-rendered page instead of holding the request (the stock gateway has no timeout).
 */
final class PublicPagesSsrGateway extends HttpGateway
{
    /** Route names rendered on the server. */
    public const ROUTES = ['home', 'legal.terms', 'legal.privacy'];

    public function dispatch(array $page): ?Response
    {
        if (! request()->routeIs(...self::ROUTES) || ! $this->shouldDispatch()) {
            return null;
        }

        try {
            $response = Http::connectTimeout((float) config('inertia.ssr.connect_timeout', 0.5))
                ->timeout((float) config('inertia.ssr.timeout', 2))
                ->post($this->getUrl('/render'), $page)
                ->throw()
                ->json();
        } catch (Exception $e) {
            if ($e instanceof StrayRequestException) {
                throw $e;
            }

            return null;
        }

        if (! is_array($response) || ! isset($response['head'], $response['body'])) {
            return null;
        }

        return new Response(implode("\n", (array) $response['head']), (string) $response['body']);
    }
}
