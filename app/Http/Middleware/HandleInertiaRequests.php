<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\Enums\Locale;
use App\Data\Fixtures\SharedFixtures;
use App\Data\Shared\AuthData;
use App\Data\Shared\AuthUserData;
use App\Data\Shared\FlashData;
use App\Data\Shared\SharedPropsData;
use App\Support\Stubs;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

/**
 * Shared props for every Inertia page = SharedPropsData (specs/contract.md "Shared props"),
 * plus `ziggy` and Inertia's `errors` bag, which are not DTOs.
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            ...$this->sharedProps($request)->toArray(),
            'ziggy' => fn (): array => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }

    private function sharedProps(Request $request): SharedPropsData
    {
        $flash = new FlashData(
            success: $request->session()->get('success'),
            error: $request->session()->get('error'),
        );

        if (Stubs::enabled()) {
            $props = SharedFixtures::shared(guest: ! Stubs::loggedIn($request));
            $props->flash = $flash;

            return $props;
        }

        return new SharedPropsData(
            appName: (string) config('app.name'),
            locale: Locale::tryFrom(app()->getLocale()) ?? Locale::Es,
            auth: new AuthData(user: $this->authUser($request)),
            flash: $flash,
            stubs: false,
        );
    }

    /**
     * Minimal mapping until feature 001 adds `avatar_url` / `locale` to users
     * (001 owns the final presenter).
     */
    private function authUser(Request $request): ?AuthUserData
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        return new AuthUserData(
            id: (int) $user->getKey(),
            name: (string) $user->name,
            email: (string) $user->email,
            avatarUrl: $user->avatar_url ?? null,
            locale: Locale::tryFrom((string) ($user->locale ?? '')) ?? Locale::Es,
        );
    }
}
