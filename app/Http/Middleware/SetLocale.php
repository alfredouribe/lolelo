<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\Enums\Locale;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * UI language. Signed in: the user's locale. Guests: `es` (BR-001-2), except on the landing (CR-007),
 * where the selector cookie wins and otherwise the browser's Accept-Language decides (Spanish → es,
 * anything else → en). Runs before HandleInertiaRequests.
 */
final class SetLocale
{
    public const COOKIE = 'locale';

    /** Routes that follow the visitor's language (CR-007): the landing and its try-it endpoint. */
    private const DETECTED = ['home', 'try.preview'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $detected = ! $user instanceof User && $request->routeIs(...self::DETECTED);

        $locale = match (true) {
            $user instanceof User => $user->locale,
            $detected => self::forVisitor($request),
            default => Locale::Es,
        };

        App::setLocale($locale->value);

        $response = $next($request);

        if ($detected) {
            $response->setVary('Accept-Language', false);
        }

        return $response;
    }

    /** Selector cookie, else Accept-Language. `en` comes first so no match (or no header) means English. */
    public static function forVisitor(Request $request): Locale
    {
        $chosen = Locale::tryFrom((string) $request->cookie(self::COOKIE));

        return $chosen ?? Locale::from($request->getPreferredLanguage([Locale::En->value, Locale::Es->value]) ?? Locale::En->value);
    }
}
