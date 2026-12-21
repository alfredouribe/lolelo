<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Data\Enums\Platform;
use App\Models\Player;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Player>
 */
class PlayerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'puuid' => Str::random(78),
            'game_name' => fake()->unique()->userName(),
            'tag_line' => strtoupper(fake()->lexify('???')),
            'platform' => Platform::LA1,
            'region' => Platform::LA1->region(),
            'profile_icon_id' => fake()->numberBetween(0, 5000),
            'summoner_level' => fake()->numberBetween(30, 600),
        ];
    }

    public function on(Platform $platform): static
    {
        return $this->state(fn (): array => ['platform' => $platform, 'region' => $platform->region()]);
    }
}
