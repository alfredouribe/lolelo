<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\PlayerLookupController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// 006 replaces this with the Inertia `Landing` page.
Route::get('/', fn () => view('welcome'))->name('home');

// 001 — auth (Google OAuth routes come last in 001; meanwhile APP_STUBS=true provides login)
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // 003/004 — player search + preview for the widget editor (CR-002)
    Route::get('/players/lookup', PlayerLookupController::class)->middleware('throttle:players-lookup')->name('players.lookup');
});
