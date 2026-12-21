<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\Enums\Locale;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** UI language = user's locale, or `es` for guests (BR-001-2). Runs before HandleInertiaRequests. */
final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        App::setLocale($user instanceof User ? $user->locale->value : Locale::Es->value);

        return $next($request);
    }
}
