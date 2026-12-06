<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\Enums\ErrorCode;
use App\Data\Shared\ErrorData;
use App\Support\Stubs;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** `auth` equivalent for routes/stubs.php: the fixture user is "logged in" via a session flag. */
final class StubAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Stubs::loggedIn($request)) {
            return $request->expectsJson()
                ? response()->json(new ErrorData(ErrorCode::Unauthenticated, 'Unauthenticated.', null), 401)
                : redirect()->route('home');
        }

        return $next($request);
    }
}
