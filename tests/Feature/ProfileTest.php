<?php

declare(strict_types=1);

use App\Data\Profile\ProfilePageData;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('profile.edit', function (): void {
    it('renders Profile/Edit matching the contract', function (): void {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile');

        $response->assertOk()->assertInertiaPropsMatch(ProfilePageData::class, 'Profile/Edit');

        $props = $response->viewData('page')['props'];
        expect($props['user'])->toBe([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatarUrl' => $user->avatar_url,
            'locale' => 'es',
        ])
            ->and(array_map(fn (BackedEnum|string $l) => $l instanceof BackedEnum ? $l->value : $l, $props['locales']))->toBe(['es', 'en'])
            ->and($props['auth']['user']['id'])->toBe($user->id)
            ->and($props['stubs'])->toBeFalse();
    });

    it('shares a null avatar when Google gave none', function (): void {
        $user = User::factory()->withoutAvatar()->create();

        $props = $this->actingAs($user)->get('/profile')->viewData('page')['props'];

        expect($props['auth']['user']['avatarUrl'])->toBeNull();
    });
});

describe('AC-001-08 profile.update', function (): void {
    it('updates name and locale and flashes in the new language', function (): void {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', ['name' => '  Nuevo Nombre ', 'locale' => 'en'])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Profile updated');

        $user->refresh();
        expect($user->name)->toBe('Nuevo Nombre')
            ->and($user->locale->value)->toBe('en');

        $props = $this->actingAs($user)->get('/profile')->viewData('page')['props'];
        expect($props['locale'])->toBe('en')
            ->and($props['flash']['success'])->toBe('Profile updated');
    });

    it('validates name length and locale', function (array $payload, string $field): void {
        $user = User::factory()->create(['name' => 'Original']);

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', $payload)
            ->assertRedirect('/profile')
            ->assertSessionHasErrors($field);

        expect($user->refresh()->name)->toBe('Original');
    })->with([
        'empty name' => [['name' => '', 'locale' => 'es'], 'name'],
        'name too long' => [['name' => str_repeat('a', 61), 'locale' => 'es'], 'name'],
        'unknown locale' => [['name' => 'Ok', 'locale' => 'fr'], 'locale'],
    ]);

    it('shows validation messages in Spanish', function (): void {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->patch('/profile', ['name' => str_repeat('a', 61), 'locale' => 'es'])
            ->assertSessionHasErrors(['name' => 'No puede tener más de 60 caracteres.']);
    });
});

describe('AC-001-09 / 10 profile.destroy', function (): void {
    it('deletes the account, logs out and redirects home', function (): void {
        $user = User::factory()->create(['email' => 'streamer@example.com']);
        $other = User::factory()->create();

        $this->actingAs($user)
            ->delete('/profile', ['confirmation' => 'streamer@example.com'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Tu cuenta y todos tus datos se eliminaron');

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertModelExists($other);
    });

    it('rejects a confirmation that does not match the email', function (string $confirmation): void {
        $user = User::factory()->create(['email' => 'streamer@example.com']);

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', ['confirmation' => $confirmation])
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('confirmation');

        $this->assertModelExists($user);
        $this->assertAuthenticatedAs($user);
    })->with([
        'different' => ['otro@example.com'],
        'different case' => ['Streamer@example.com'],
        'empty' => [''],
    ]);
});
