<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The render domain serves only /w/… (005 plan, D-10): main-domain (web) routes answer 404
 * there. No-op when both domains are the same host.
 */
final class RejectRenderDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $render = (string) config('app.render_domain');
        $main = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        if ($render !== '' && $render !== $main && $request->getHost() === $render) {
            abort(404);
        }

        return $next($request);
    }
}
