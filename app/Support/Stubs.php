<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Stub mode (APP_STUBS=true): contract routes answer with app/Data/Fixtures
 * so the frontend can work before the backend exists. See specs/contract.md "Stubs".
 * Never enabled in production, whatever APP_STUBS says.
 */
final class Stubs
{
    public const SESSION_KEY = 'stubs.logged_in';

    public static function enabled(): bool
    {
        return (bool) config('app.stubs') && ! app()->environment('production');
    }

    public static function loggedIn(Request $request): bool
    {
        return (bool) $request->session()->get(self::SESSION_KEY, false);
    }
}
