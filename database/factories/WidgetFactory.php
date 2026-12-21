<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Data\Enums\Queue;
use App\Data\Enums\TemplateSlug;
use App\Data\Fixtures\TemplateFixtures;
use App\Models\Player;
use App\Models\Template;
use App\Models\User;
use App\Models\Widget;
use App\Support\Widgets\PublicToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Needs the templates table seeded (TemplateSeeder).
 *
 * @extends Factory<Widget>
 */
class WidgetFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'player_id' => Player::factory(),
            'template_id' => fn (): int => Template::where('slug', TemplateSlug::CompactLine->value)->valueOrFail('id'),
            'name' => fake()->words(2, true),
            'public_token' => fn (): string => PublicToken::generate(),
            'queue' => Queue::RankedSolo,
            'config' => TemplateFixtures::defaultConfig(TemplateSlug::CompactLine),
            'is_active' => true,
        ];
    }

    public function paused(): static
    {
        return $this->state(['is_active' => false]);
    }
}
