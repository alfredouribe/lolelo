<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Data\Fixtures\TemplateFixtures;
use App\Models\Template;
use Illuminate\Database\Seeder;

/** The 14 system templates (4 of Phase 1 + 4 of CR-005 + 6 of CR-006), from TemplateFixtures (AC-004-17). Idempotent. */
class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TemplateFixtures::all() as $template) {
            Template::updateOrCreate(
                ['slug' => $template->slug->value],
                [
                    'name' => $template->name,
                    'description' => $template->description,
                    'is_system' => true,
                    'default_config' => $template->defaultConfig,
                    'version' => $template->version,
                ],
            );
        }
    }
}
