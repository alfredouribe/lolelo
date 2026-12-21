<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Data\Enums\Locale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'avatar_url' => 'https://lh3.googleusercontent.com/a/'.Str::random(16),
            'google_id' => (string) fake()->unique()->numerify('1####################'),
            'locale' => Locale::Es,
            'remember_token' => Str::random(10),
        ];
    }

    public function withoutAvatar(): static
    {
        return $this->state(fn (): array => ['avatar_url' => null]);
    }

    public function english(): static
    {
        return $this->state(fn (): array => ['locale' => Locale::En]);
    }
}
