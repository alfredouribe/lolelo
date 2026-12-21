<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Data\Shared\AuthUserData;
use App\Models\User;

/** User model → AuthUserData (contract "Comunes"). google_id never leaves the backend. */
final class UserPresenter
{
    public static function auth(User $user): AuthUserData
    {
        return new AuthUserData(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            avatarUrl: $user->avatar_url,
            locale: $user->locale,
        );
    }
}
