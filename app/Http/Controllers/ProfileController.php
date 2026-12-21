<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\Enums\Locale;
use App\Data\Profile\ProfileDeleteData;
use App\Data\Profile\ProfilePageData;
use App\Data\Profile\ProfileUpdateData;
use App\Http\Presenters\UserPresenter;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** AC-001-08 / 09 / 10 */
final class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', new ProfilePageData(
            user: UserPresenter::auth($this->user($request)),
            locales: Locale::cases(),
        ));
    }

    public function update(Request $request, ProfileUpdateData $data): RedirectResponse
    {
        $this->user($request)->update([
            'name' => trim($data->name),
            'locale' => $data->locale,
        ]);

        // The flash is shown after the redirect, already in the new language.
        App::setLocale($data->locale->value);

        return back()->with('success', __('auth.profile_updated'));
    }

    public function destroy(Request $request, ProfileDeleteData $data): RedirectResponse
    {
        $user = $this->user($request);

        if ($data->confirmation !== $user->email) {
            throw ValidationException::withMessages([
                'confirmation' => __('auth.delete_confirmation_mismatch'),
            ]);
        }

        // Log out first: logout() cycles remember_token and save()s the user, which would
        // re-insert the row if it were already deleted.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Riot accounts, widgets and snapshots go with it via ON DELETE CASCADE (data-model).
        DB::transaction(fn () => $user->delete());

        return redirect()->route('home')->with('success', __('auth.account_deleted'));
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
