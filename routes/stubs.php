<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Stub routes (APP_STUBS=true, never in production)
|--------------------------------------------------------------------------
|
| Same URIs and route names as specs/contract.md, answering with the fixtures
| in app/Data/Fixtures (D-14). Lets the frontend build every page before the
| backend exists. Actions validate with the request DTO (so 422 / error bags are
| realistic) and then redirect with a success flash without persisting anything.
|
| Login: GET /auth/google/redirect signs in the fixture user directly.
|
| Scenario switches (stub-only, not part of the contract):
|   /dashboard?empty=1 · /widgets/create?full=1 · /widgets/{id}/edit?mode=custom (007)
|   /players/lookup?…&case=ranked|master|unranked|losingStreak&status=ok|stale|pending
|   /players/lookup?gameName=notfound&… → 404 RIOT_ACCOUNT_NOT_FOUND
|   POST /try/preview?fail=404|429|503 (or gameName "notfound") → error answers
|   /w/{token}?status=ok|stale|pending|unavailable|disabled (also /data)
|   /w/{token}?template={slug} · /w/{token}?custom=1[&starter={slug}] (009/CR-005)
|   Any token other than WidgetFixtures::TOKEN → 404 WIDGET_NOT_FOUND.
|
| Registered from bootstrap/app.php only when App\Support\Stubs::enabled().
*/

use App\Actions\Widgets\SaveCustomCode;
use App\Data\Enums\ErrorCode;
use App\Data\Enums\TemplateSlug;
use App\Data\Enums\WidgetMode;
use App\Data\Enums\WidgetStatus;
use App\Data\Fixtures\LandingFixtures;
use App\Data\Fixtures\PlayerFixtures;
use App\Data\Fixtures\ProfileFixtures;
use App\Data\Fixtures\SharedFixtures;
use App\Data\Fixtures\WidgetFixtures;
use App\Data\Landing\TryPreviewRequestData;
use App\Data\Players\PlayerLookupQueryData;
use App\Data\Profile\ProfileDeleteData;
use App\Data\Profile\ProfileUpdateData;
use App\Data\Shared\ErrorData;
use App\Data\Widgets\WidgetUpsertData;
use App\Http\Controllers\WidgetPreviewController;
use App\Http\Middleware\RenderSecurityHeaders;
use App\Http\Middleware\StubAuthenticate;
use App\Support\Stubs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

$ok = fn (string $message) => back()->with('success', "[stub] {$message}");

// 007: custom code is compiled for real (no database needed), so errors and warnings are the real ones.
$saved = function (Request $request, string $message): string {
    $data = WidgetUpsertData::validateAndCreate($request->all());
    if ($data->mode !== WidgetMode::Custom) {
        return "[stub] {$message}";
    }
    $warnings = count(app(SaveCustomCode::class)->compile($data)->warnings());

    return '[stub] '.($warnings > 0 ? trans_choice('widgets.flash.saved_with_warnings', $warnings, ['count' => $warnings]) : $message);
};

// ---------------------------------------------------------------- main domain

Route::middleware('web')->group(function () use ($ok, $saved): void {
    // 006 — landing
    Route::get('/', fn () => Inertia::render('Landing', LandingFixtures::page()->toArray()))->name('home');

    Route::post('/try/preview', function (Request $request) {
        $data = TryPreviewRequestData::validateAndCreate($request->all());

        // ?fail=404|429|503 (or gameName "notfound") → the error answers of the real endpoint.
        $fail = strtolower($data->gameName) === 'notfound' ? '404' : (string) $request->query('fail');
        $error = match ($fail) {
            '404' => [404, new ErrorData(ErrorCode::RiotAccountNotFound, "No encontramos {$data->gameName}#{$data->tagLine} en {$data->platform->value}", null)],
            '429' => [429, new ErrorData(ErrorCode::RateLimited, 'Hiciste muchas pruebas, espera 42 s', 42)],
            '503' => [503, new ErrorData(ErrorCode::RiotUnavailable, 'Riot no responde, intenta en unos minutos', null)],
            default => null,
        };
        if ($error !== null) {
            return response()->json($error[1], $error[0]);
        }

        // response()->json(): a Data returned from a POST would answer 201, the contract says 200.
        return response()->json(LandingFixtures::tryPreview($data->templateSlug));
    })->name('try.preview');

    Route::get('/legal/terms', fn () => Inertia::render('Legal/Terms'))->name('legal.terms');
    Route::get('/legal/privacy', fn () => Inertia::render('Legal/Privacy'))->name('legal.privacy');

    // 001 — auth (stub login: no Google round-trip)
    $login = function (Request $request) {
        $request->session()->regenerate();
        $request->session()->put(Stubs::SESSION_KEY, true);

        return redirect()->intended(route('dashboard'))->with('success', '[stub] Sesión iniciada');
    };
    Route::get('/auth/google/redirect', $login)->name('auth.google.redirect');
    Route::get('/auth/google/callback', $login)->name('auth.google.callback');

    Route::post('/logout', function (Request $request) {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');

    Route::middleware(StubAuthenticate::class)->group(function () use ($ok, $saved): void {
        // 001/004 — dashboard
        Route::get('/dashboard', fn (Request $request) => Inertia::render(
            'Dashboard/Index',
            ($request->boolean('empty') ? WidgetFixtures::emptyDashboard() : WidgetFixtures::dashboard())->toArray(),
        ))->name('dashboard');

        // 001 — profile
        Route::get('/profile', fn () => Inertia::render('Profile/Edit', ProfileFixtures::page()->toArray()))->name('profile.edit');

        Route::patch('/profile', function (Request $request) use ($ok) {
            ProfileUpdateData::validate($request->all());

            return $ok('Perfil actualizado');
        })->name('profile.update');

        Route::delete('/profile', function (Request $request) {
            ProfileDeleteData::validate($request->all());
            $request->session()->invalidate();

            return redirect()->route('home')->with('success', '[stub] Cuenta eliminada');
        })->name('profile.destroy');

        // 004 — player search for the widget editor (CR-002)
        Route::get('/players/lookup', function (Request $request) {
            $query = PlayerLookupQueryData::validateAndCreate($request->query());

            if (strtolower($query->gameName) === 'notfound') {
                return response()->json(new ErrorData(ErrorCode::RiotAccountNotFound, "No encontramos la cuenta {$query->gameName}#{$query->tagLine}", null), 404);
            }

            $lookup = PlayerFixtures::lookup(
                (string) $request->query('case', 'ranked'),
                WidgetStatus::tryFrom((string) $request->query('status', 'ok')) ?? WidgetStatus::Ok,
            );

            return PlayerFixtures::withRiotId($lookup, $query->gameName, $query->tagLine, $query->platform);
        })->name('players.lookup');

        // 004 — widgets
        Route::get('/widgets/create', function (Request $request) {
            $page = WidgetFixtures::createPage();
            if ($request->boolean('full')) {
                $page->limits = SharedFixtures::limits(widgets: $page->limits->maxWidgets);
            }

            return Inertia::render('Widgets/Create', $page->toArray());
        })->name('widgets.create');

        Route::post('/widgets', function (Request $request) use ($saved) {
            $message = $saved($request, 'Widget creado');
            $custom = $request->input('mode') === 'custom' ? ['mode' => 'custom'] : [];

            return redirect()->route('widgets.edit', [WidgetFixtures::ID, ...$custom])->with('success', $message);
        })->name('widgets.store');

        Route::get('/widgets/{widget}/edit', fn (Request $request) => Inertia::render('Widgets/Edit', ($request->query('mode') === 'custom' ? WidgetFixtures::customEditPage() : WidgetFixtures::editPage())->toArray()))->name('widgets.edit');

        Route::put('/widgets/{widget}', fn (Request $request) => back()->with('success', $saved($request, 'Widget guardado')))->name('widgets.update');

        Route::delete('/widgets/{widget}', fn () => redirect()->route('dashboard')->with('success', '[stub] Widget eliminado'))->name('widgets.destroy');

        // 003 — manual refresh of the widget's player
        Route::post('/widgets/{widget}/sync', fn () => $ok('Sincronización encolada'))->name('widgets.sync');

        // 005 — token
        Route::post('/widgets/{widget}/token', fn () => $ok('URL regenerada'))->name('widgets.token.regenerate');

        // 007 — custom code. The preview is the real one, always with an example player (no Riot, no database).
        Route::post('/widgets/preview', function (Request $request) {
            $request->merge(['source' => 'sample', 'sample' => $request->input('sample') ?? 'ranked']);

            return app()->call(WidgetPreviewController::class, ['request' => $request]);
        })->name('widgets.preview');

        Route::get('/widgets/{widget}/revisions/{revision}', fn (string $widget, string $revision) => response()->json(WidgetFixtures::revision((int) $revision)))
            ->whereNumber('revision')->name('widgets.revisions.show');
    });
});

// -------------------------------------------------------------- render domain

Route::domain(config('app.render_domain'))->middleware('render')->group(function (): void {
    $widget = function (Request $request, string $token) {
        if ($token !== WidgetFixtures::TOKEN) {
            return null;
        }

        $status = WidgetStatus::tryFrom((string) $request->query('status', 'ok')) ?? WidgetStatus::Ok;

        // 009: ?custom=1 → a custom-code widget (the CSS only on render.show, like the real one).
        // ?template={slug} → that system template; ?custom=1&starter={slug} → that code starter, clean.
        $slug = TemplateSlug::tryFrom((string) $request->query('template', $request->query('starter', '')));
        if ($request->boolean('custom')) {
            return WidgetFixtures::customRender($status, withCss: ! str_ends_with($request->path(), '/data'), starter: $request->has('starter') ? $slug : null);
        }

        return WidgetFixtures::render($status, $slug ?? TemplateSlug::CompactLine);
    };

    Route::get('/w/{token}', function (Request $request, string $token) use ($widget) {
        $data = $widget($request, $token);

        if ($data === null) {
            return response('<!DOCTYPE html><html><head><meta charset="utf-8"><title>404</title></head><body style="margin:0"></body></html>', 404);
        }
        $request->attributes->set(RenderSecurityHeaders::CUSTOM, $data->templateSlug === null);

        return response()->view('render.show', [
            'data' => $data,
            'json' => json_encode($data->toArray(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
        ]);
    })->name('render.show');

    Route::get('/w/{token}/data', function (Request $request, string $token) use ($widget) {
        return $widget($request, $token)
            ?? response()->json(new ErrorData(ErrorCode::WidgetNotFound, 'Widget not found.', null), 404);
    })->name('render.data');
});
