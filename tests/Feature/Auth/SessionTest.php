<?php

declare(strict_types=1);

use App\Data\Enums\Locale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('AC-001-06 logout', function (): void {
    it('logs out, invalidates the session and redirects home', function (): void {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['foo' => 'bar'])
            ->post('/logout')
            ->assertRedirect(route('home'))
            ->assertSessionMissing('foo');

        $this->assertGuest();
    });

    it('rejects guests', function (): void {
        $this->post('/logout')->assertRedirect(route('home'));
    });
});

describe('AC-001-07 auth guard', function (): void {
    it('redirects guests home with a flash and keeps the intended URL', function (string $method, string $uri): void {
        $this->call($method, $uri)
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Inicia sesión para continuar')
            ->assertSessionHas('url.intended', url($uri));
    })->with([
        ['GET', '/profile'],
    ]);

    it('answers 401 JSON to guests that expect JSON, without a flash', function (): void {
        $this->getJson('/profile')->assertUnauthorized()->assertSessionMissing('error');
    });
});

describe('BR-001-2 / AC-001-08 locale', function (): void {
    it('uses es for guests', function (): void {
        $this->post('/logout');

        expect(app()->getLocale())->toBe('es');
    });

    it('uses the user locale', function (): void {
        $user = User::factory()->english()->create();

        $this->actingAs($user)->get('/profile')->assertOk();

        expect(app()->getLocale())->toBe('en');
    });
});

it('never serializes google_id', function (): void {
    $user = User::factory()->create();

    expect($user->toArray())->not->toHaveKey('google_id')
        ->and($user->locale)->toBe(Locale::Es);
});
