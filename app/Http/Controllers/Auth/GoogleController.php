<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\UpsertGoogleUser;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/** Google OAuth (spec 001): AC-001-01 redirect, AC-001-02..05 callback. */
final class GoogleController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        // The Google driver asks for openid, profile and email by default: nothing else (AC-001-01).
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, UpsertGoogleUser $upsert): RedirectResponse
    {
        // Cancelled on Google's screen (?error=access_denied) → AC-001-05.
        if ($request->has('error') || ! $request->has('code')) {
            return $this->failed();
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            // Bad state (CSRF), expired code, Google down… Never log personal data.
            Log::warning('Google sign-in failed', ['exception' => $e::class]);

            return $this->failed();
        }

        if (! $google->getId() || ! $google->getEmail()) {
            return $this->failed();
        }

        Auth::login($upsert->handle($google), remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function failed(): RedirectResponse
    {
        return redirect()->route('home')->with('error', __('auth.google_failed'));
    }
}
