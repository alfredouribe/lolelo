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
|   /dashboard?empty=1 · /riot-accounts?empty=1 · /widgets/create?full=1
|   /riot-accounts/{id}/variables?case=ranked|master|unranked|losingStreak
|   /w/{token}?status=ok|stale|pending|unavailable|disabled (also /data)
|   Any token other than WidgetFixtures::TOKEN → 404 WIDGET_NOT_FOUND.
|
| Registered from bootstrap/app.php only when App\Support\Stubs::enabled().
*/

use App\Data\Enums\ErrorCode;
use App\Data\Enums\WidgetStatus;
use App\Data\Fixtures\LandingFixtures;
use App\Data\Fixtures\ProfileFixtures;
use App\Data\Fixtures\RiotAccountFixtures;
use App\Data\Fixtures\SharedFixtures;
use App\Data\Fixtures\VariablesFixtures;
use App\Data\Fixtures\WidgetFixtures;
use App\Data\Landing\TryPreviewRequestData;
use App\Data\Profile\ProfileDeleteData;
use App\Data\Profile\ProfileUpdateData;
use App\Data\Riot\LinkRiotAccountData;
use App\Data\Riot\VariablesPreviewData;
use App\Data\Riot\VariablesPreviewQueryData;
use App\Data\Shared\ErrorData;
use App\Data\Widgets\WidgetUpsertData;
use App\Http\Middleware\StubAuthenticate;
use App\Support\Stubs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

$ok = fn (string $message) => back()->with('success', "[stub] {$message}");

// ---------------------------------------------------------------- main domain

Route::middleware('web')->group(function () use ($ok): void {
    // 006 — landing
    Route::get('/', fn () => Inertia::render('Landing', LandingFixtures::page()->toArray()))->name('home');

    Route::post('/try/preview', function (Request $request) {
        $data = TryPreviewRequestData::validateAndCreate($request->all());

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

    Route::middleware(StubAuthenticate::class)->group(function () use ($ok): void {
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

        // 002 — riot accounts
        Route::get('/riot-accounts', fn (Request $request) => Inertia::render(
            'RiotAccounts/Index',
            ($request->boolean('empty') ? RiotAccountFixtures::emptyPage() : RiotAccountFixtures::page())->toArray(),
        ))->name('riot-accounts.index');

        Route::post('/riot-accounts', function (Request $request) use ($ok) {
            LinkRiotAccountData::validate($request->all());

            return $ok('Cuenta vinculada');
        })->name('riot-accounts.store');

        Route::delete('/riot-accounts/{riotAccount}', fn () => $ok('Cuenta eliminada'))->name('riot-accounts.destroy');
        Route::post('/riot-accounts/{riotAccount}/verification', fn () => $ok('Verificación iniciada'))->name('riot-accounts.verification.start');
        Route::post('/riot-accounts/{riotAccount}/verification/check', fn () => $ok('Cuenta verificada'))->name('riot-accounts.verification.check');

        // 003 — sync + variables preview
        Route::post('/riot-accounts/{riotAccount}/sync', fn () => $ok('Sincronización encolada'))->name('riot-accounts.sync');

        Route::get('/riot-accounts/{riotAccount}/variables', function (Request $request) {
            VariablesPreviewQueryData::validate($request->only(['queue', 'locale']));

            $variables = match ($request->query('case', 'ranked')) {
                'master' => VariablesFixtures::master(),
                'unranked' => VariablesFixtures::unranked(),
                'losingStreak' => VariablesFixtures::losingStreak(),
                default => VariablesFixtures::ranked(),
            };

            return new VariablesPreviewData(status: WidgetStatus::Ok, variables: $variables);
        })->name('riot-accounts.variables');

        // 004 — widgets
        Route::get('/widgets/create', function (Request $request) {
            $page = WidgetFixtures::createPage();
            if ($request->boolean('full')) {
                $page->limits = SharedFixtures::limits(widgets: $page->limits->maxWidgets);
            }

            return Inertia::render('Widgets/Create', $page->toArray());
        })->name('widgets.create');

        Route::post('/widgets', function (Request $request) {
            WidgetUpsertData::validate($request->all());

            return redirect()->route('widgets.edit', WidgetFixtures::ID)->with('success', '[stub] Widget creado');
        })->name('widgets.store');

        Route::get('/widgets/{widget}/edit', fn () => Inertia::render('Widgets/Edit', WidgetFixtures::editPage()->toArray()))->name('widgets.edit');

        Route::put('/widgets/{widget}', function (Request $request) use ($ok) {
            WidgetUpsertData::validate($request->all());

            return $ok('Widget guardado');
        })->name('widgets.update');

        Route::delete('/widgets/{widget}', fn () => redirect()->route('dashboard')->with('success', '[stub] Widget eliminado'))->name('widgets.destroy');

        // 005 — token
        Route::post('/widgets/{widget}/token', fn () => $ok('URL regenerada'))->name('widgets.token.regenerate');
    });
});

// -------------------------------------------------------------- render domain

Route::domain(config('app.render_domain'))->group(function (): void {
    $widget = function (Request $request, string $token) {
        if ($token !== WidgetFixtures::TOKEN) {
            return null;
        }

        $status = WidgetStatus::tryFrom((string) $request->query('status', 'ok')) ?? WidgetStatus::Ok;

        return WidgetFixtures::render($status);
    };

    Route::get('/w/{token}', function (Request $request, string $token) use ($widget) {
        $data = $widget($request, $token);

        if ($data === null) {
            return response('<!DOCTYPE html><html><head><meta charset="utf-8"><title>404</title></head><body style="margin:0"></body></html>', 404);
        }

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
