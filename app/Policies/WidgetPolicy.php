<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Widget;
use Illuminate\Auth\Access\Response;

/** Only the owner touches a widget; others get 404, not 403, so ids do not leak (AC-004-16). */
final class WidgetPolicy
{
    public function manage(User $user, Widget $widget): Response
    {
        return $widget->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
