<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headers of the public widget (AC-005-11). A custom-code widget (request attribute CUSTOM, set
 * by render.show) also needs, per spike S-1 (AC-009-14): inline styles, because the srcdoc
 * iframe inherits this policy and carries its CSS in <style>; and data: images (UrlPolicy). The
 * page itself never holds user content outside the sandboxed iframe. While the render Vite dev server is running
 * (public/render.hot, local only) its origin is allowed too, or HMR could not load.
 */
final class RenderSecurityHeaders
{
    public const CUSTOM = 'render.custom';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', self::policy((bool) $request->attributes->get(self::CUSTOM)));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->remove('Set-Cookie');

        return $response;
    }

    public static function policy(bool $custom = false): string
    {
        $self = "'self'";
        $script = $self;
        $style = $self;
        $connect = $self;
        $font = $self;
        $img = "'self' https://ddragon.leagueoflegends.com https://raw.communitydragon.org";

        if ($custom) {
            $style .= " 'unsafe-inline'";
            $img .= ' data:';
        }

        // Local + render Vite dev server running: allow it. Its origin is often an IPv6 literal
        // (http://[::1]:5174), which CSP host-sources cannot express, so use scheme-sources.
        if (app()->isLocal() && is_file(public_path('render.hot'))) {
            $script .= ' http:';
            $style .= $custom ? ' http:' : " http: 'unsafe-inline'";
            $connect .= ' http: ws:';
            $font .= ' http:';
        }

        return implode('; ', [
            "default-src 'none'",
            "script-src {$script}",
            "style-src {$style}",
            "img-src {$img}",
            "font-src {$font}",
            "connect-src {$connect}",
            "base-uri 'none'",
            "form-action 'none'",
            'frame-ancestors *',
        ]);
    }
}
