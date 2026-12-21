<?php

declare(strict_types=1);

namespace Database\Factories;

use App\CustomCode\CompileCustomCode;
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

    /** A custom-code widget (CR-004), compiled as a save would (009). */
    public function custom(string $html = '<div class="w">{{ rank_label }} · {{ lp }} LP</div>', string $css = '.w { color: #fff }'): static
    {
        return $this->state(function () use ($html, $css): array {
            $compiled = (new CompileCustomCode)->handle($html, $css);

            return [
                'template_id' => null,
                'custom_html' => $html,
                'custom_css' => $css,
                'compiled_html' => $compiled->html,
                'compiled_css' => $compiled->css,
                'compiled_ast' => $compiled->template?->toArray(),
                'code_revision' => 1,
            ];
        });
    }
}
