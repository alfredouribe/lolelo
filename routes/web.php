<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PlayerLookupController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seo\SeoController;
use App\Http\Controllers\TryPreviewController;
use App\Http\Controllers\WidgetController;
use App\Http\Controllers\WidgetPreviewController;
use App\Http\Controllers\WidgetRevisionController;
use App\Http\Controllers\WidgetSyncController;
use App\Http\Controllers\WidgetTokenController;
use Illuminate\Support\Facades\Route;

// 006 — landing, try-it preview (no account) and legal pages
Route::get('/', LandingController::class)->name('home');
Route::post('/try/preview', TryPreviewController::class)->middleware('throttle:try-preview')->name('try.preview');
// CR-007 — a guest picks the landing language (cookie)
Route::post('/locale', LocaleController::class)->middleware('guest')->name('locale.update');
Route::inertia('/legal/terms', 'Legal/Terms')->name('legal.terms');
Route::inertia('/legal/privacy', 'Legal/Privacy')->name('legal.privacy');

// CR-011 — crawlers and LLMs
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');

// 001 — auth: Google OAuth (the only sign-in method, AC-001-01..05)
Route::middleware(['guest', 'throttle:oauth'])->group(function (): void {
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // 004 — dashboard + widget editor
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('widgets', WidgetController::class)->except(['index', 'show']);
    Route::post('/widgets/{widget}/sync', WidgetSyncController::class)->name('widgets.sync');
    Route::post('/widgets/{widget}/token', WidgetTokenController::class)->name('widgets.token.regenerate');

    // 007 — custom code: live preview and saved versions (CR-004)
    Route::post('/widgets/preview', WidgetPreviewController::class)->middleware('throttle:widgets-preview')->name('widgets.preview');
    Route::get('/widgets/{widget}/revisions/{revision}', WidgetRevisionController::class)->name('widgets.revisions.show');

    // 003/004 — player search + preview for the widget editor (CR-002)
    Route::get('/players/lookup', PlayerLookupController::class)->middleware('throttle:players-lookup')->name('players.lookup');
});
