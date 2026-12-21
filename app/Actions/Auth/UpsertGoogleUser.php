<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Data\Enums\Locale;
use App\Models\User;
use Laravel\Socialite\Contracts\User as GoogleUser;

/**
 * The account behind a Google sign-in (spec 001). Keeps only name, email, avatar and Google id
 * (BR-001-1, C-PRIV-1).
 *
 * - Known google_id: refresh avatar and email; name and locale stay as the user set them (AC-001-03).
 * - New google_id with a known email: link it (Google verifies emails) (AC-001-04).
 * - Otherwise: a new user in Spanish (AC-001-02).
 */
final class UpsertGoogleUser
{
    public function handle(GoogleUser $google): User
    {
        $googleId = (string) $google->getId();
        $email = (string) $google->getEmail();
        $avatar = $google->getAvatar() ?: null;

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user !== null) {
            $user->avatar_url = $avatar;
            // A changed Google email that another account already uses keeps the old one.
            if ($email !== '' && $email !== $user->email && ! User::query()->where('email', $email)->exists()) {
                $user->email = $email;
            }
            $user->save();

            return $user;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->forceFill(['google_id' => $googleId, 'avatar_url' => $avatar])->save();

            return $user;
        }

        return User::query()->create([
            'name' => $google->getName() ?: (string) strstr($email, '@', true),
            'email' => $email,
            'avatar_url' => $avatar,
            'google_id' => $googleId,
            'locale' => Locale::Es,
        ]);
    }
}
