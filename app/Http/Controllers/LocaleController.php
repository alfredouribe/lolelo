<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\Landing\UpdateLocaleData;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** locale.update (CR-007): a guest picks the landing language; kept one year in a cookie. */
final class LocaleController extends Controller
{
    private const ONE_YEAR_MINUTES = 60 * 24 * 365;

    public function __invoke(Request $request): RedirectResponse
    {
        $data = UpdateLocaleData::validateAndCreate($request->all());

        return redirect()->route('home')
            ->withCookie(cookie(SetLocale::COOKIE, $data->locale->value, self::ONE_YEAR_MINUTES));
    }
}
