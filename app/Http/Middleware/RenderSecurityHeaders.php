<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers of the public widget (AC-005-11). While the render Vite dev server is running
 * (public/render.hot, local only) its origin is allowed too, or HMR could not load.
 */
final class RenderSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', self::policy());
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->remove('Set-Cookie');

        return $response;
    }

    public static function policy(): string
    {
        $self = "'self'";
        $script = $self;
        $style = $self;
        $connect = $self;
        $font = $self;

        // Local + render Vite dev server running: allow it. Its origin is often an IPv6 literal
        // (http://[::1]:5174), which CSP host-sources cannot express, so use scheme-sources.
        if (app()->isLocal() && is_file(public_path('render.hot'))) {
            $script .= ' http:';
            $style .= " http: 'unsafe-inline'";
            $connect .= ' http: ws:';
            $font .= ' http:';
        }

        return implode('; ', [
            "default-src 'none'",
            "script-src {$script}",
            "style-src {$style}",
            "img-src 'self' https://ddragon.leagueoflegends.com https://raw.communitydragon.org",
            "font-src {$font}",
            "connect-src {$connect}",
            "base-uri 'none'",
            "form-action 'none'",
            'frame-ancestors *',
        ]);
    }
}
