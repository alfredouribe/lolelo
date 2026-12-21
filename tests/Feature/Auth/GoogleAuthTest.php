<?php

declare(strict_types=1);

use App\Data\Enums\Locale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

/* Spec 001 — Google OAuth (AC-001-01..05). Google itself is never called: Socialite is mocked. */

uses(RefreshDatabase::class);

function googleUser(string $id = '1234567890', string $email = 'streamer@example.com', ?string $name = 'Kaiser Streams', ?string $avatar = 'https://lh3.googleusercontent.com/a/new'): SocialiteUser
{
    return (new SocialiteUser)->map(['id' => $id, 'email' => $email, 'name' => $name, 'avatar' => $avatar]);
}

function fakeGoogleReturns(SocialiteUser|Throwable $result): void
{
    $driver = Mockery::mock(GoogleProvider::class);
    $result instanceof Throwable
        ? $driver->shouldReceive('user')->andThrow($result)
        : $driver->shouldReceive('user')->andReturn($result);
    Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
}

describe('AC-001-01 redirect', function (): void {
    it('sends the visitor to Google with the basic scopes and a state', function (): void {
        $response = $this->get('/auth/google/redirect')->assertRedirect();
        $location = (string) $response->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        expect($location)->toStartWith('https://accounts.google.com/o/oauth2/auth')
            ->and(explode(' ', (string) $query['scope']))->toEqualCanonicalizing(['openid', 'email', 'profile'])
            ->and($query['state'] ?? '')->not->toBe('')
            ->and($query['redirect_uri'] ?? null)->toBe(config('services.google.redirect'));
    });

    it('sends a signed-in user to the dashboard', function (): void {
        $this->actingAs(User::factory()->create())->get('/auth/google/redirect')->assertRedirect(route('dashboard'));
    });
});

describe('AC-001-02..04 callback', function (): void {
    it('creates a new user in Spanish and signs them in with remember', function (): void {
        fakeGoogleReturns(googleUser());

        $response = $this->get('/auth/google/callback?code=abc&state=xyz')->assertRedirect(route('dashboard'));

        $user = User::query()->sole();
        expect($user->only(['name', 'email', 'avatar_url', 'google_id']))->toBe([
            'name' => 'Kaiser Streams', 'email' => 'streamer@example.com', 'avatar_url' => 'https://lh3.googleusercontent.com/a/new', 'google_id' => '1234567890',
        ])->and($user->locale)->toBe(Locale::Es);
        $this->assertAuthenticatedAs($user);
        expect(collect($response->headers->getCookies())->contains(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_')))->toBeTrue();
    });

    it('stores no avatar when Google has none', function (): void {
        fakeGoogleReturns(googleUser(avatar: null));

        $this->get('/auth/google/callback?code=abc');

        expect(User::query()->sole()->avatar_url)->toBeNull();
    });

    it('updates avatar and email of a known user without touching name or locale (AC-001-03)', function (): void {
        $user = User::factory()->english()->create(['google_id' => '1234567890', 'name' => 'Mi nombre', 'email' => 'old@example.com']);
        fakeGoogleReturns(googleUser(email: 'new@example.com', name: 'Google Name'));

        $this->withSession(['url.intended' => url('/profile')])
            ->get('/auth/google/callback?code=abc')
            ->assertRedirect(url('/profile'));

        $user->refresh();
        expect($user->email)->toBe('new@example.com')
            ->and($user->avatar_url)->toBe('https://lh3.googleusercontent.com/a/new')
            ->and($user->name)->toBe('Mi nombre')
            ->and($user->locale)->toBe(Locale::En)
            ->and(User::query()->count())->toBe(1);
    });

    it('keeps the old email when the new Google email belongs to another account', function (): void {
        $user = User::factory()->create(['google_id' => '1234567890', 'email' => 'mine@example.com']);
        User::factory()->create(['email' => 'taken@example.com']);
        fakeGoogleReturns(googleUser(email: 'taken@example.com'));

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('dashboard'));

        expect($user->refresh()->email)->toBe('mine@example.com');
        $this->assertAuthenticatedAs($user);
    });

    it('links a new Google id to an existing email (AC-001-04)', function (): void {
        $user = User::factory()->create(['email' => 'streamer@example.com', 'google_id' => '999']);
        fakeGoogleReturns(googleUser());

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('dashboard'));

        expect($user->refresh()->google_id)->toBe('1234567890')
            ->and(User::query()->count())->toBe(1);
        $this->assertAuthenticatedAs($user);
    });
});

describe('AC-001-05 failures', function (): void {
    it('goes home with an error when the user cancels on Google', function (): void {
        $this->get('/auth/google/callback?error=access_denied&state=xyz')
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'No se pudo iniciar sesión con Google');

        $this->assertGuest();
    });

    it('goes home with an error when the state does not match or Google fails', function (Throwable $error): void {
        fakeGoogleReturns($error);

        $this->get('/auth/google/callback?code=abc&state=bad')
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'No se pudo iniciar sesión con Google');

        $this->assertGuest();
        expect(User::query()->count())->toBe(0);
    })->with([
        'bad state' => [new InvalidStateException],
        'Google down' => [new RuntimeException('cURL error 28')],
    ]);

    it('rejects a Google answer without email', function (): void {
        fakeGoogleReturns(googleUser(email: ''));

        $this->get('/auth/google/callback?code=abc')->assertRedirect(route('home'));

        expect(User::query()->count())->toBe(0);
    });
});
