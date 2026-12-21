<?php

declare(strict_types=1);

use App\Data\Enums\TemplateSlug;
use App\Data\Enums\WidgetStatus;
use App\Data\Fixtures;
use Tests\Support\ContractAssertions;
use Tests\TestCase;

/*
 * Fixtures are the "shape examples" of the contract (D-14): each one must survive
 * a DTO round-trip unchanged, so stubs and contract tests never drift from the DTOs.
 */

uses(TestCase::class);

it('round-trips every fixture through its DTO', function (Closure $make): void {
    $dto = $make();

    ContractAssertions::assertMatchesDto($dto::class, $dto->toArray(), $dto::class);
})->with([
    'shared' => fn () => Fixtures\SharedFixtures::shared(),
    'shared guest' => fn () => Fixtures\SharedFixtures::shared(guest: true),
    'landing' => fn () => Fixtures\LandingFixtures::page(),
    'try preview' => fn () => Fixtures\LandingFixtures::tryPreview(),
    'profile' => fn () => Fixtures\ProfileFixtures::page(),
    'player kaiser' => fn () => Fixtures\PlayerFixtures::kaiser(),
    'player lookup' => fn () => Fixtures\PlayerFixtures::lookup(),
    'player lookup pending' => fn () => Fixtures\PlayerFixtures::lookup('master', WidgetStatus::Pending),
    'variables ranked' => fn () => Fixtures\VariablesFixtures::ranked(),
    'variables master' => fn () => Fixtures\VariablesFixtures::master(),
    'variables unranked' => fn () => Fixtures\VariablesFixtures::unranked(),
    'variables losing' => fn () => Fixtures\VariablesFixtures::losingStreak(),
    'dashboard' => fn () => Fixtures\WidgetFixtures::dashboard(),
    'create page' => fn () => Fixtures\WidgetFixtures::createPage(),
    'edit page' => fn () => Fixtures\WidgetFixtures::editPage(),
    ...array_combine(
        array_map(fn (WidgetStatus $s) => "render {$s->value}", WidgetStatus::cases()),
        array_map(fn (WidgetStatus $s) => fn () => Fixtures\WidgetFixtures::render($s), WidgetStatus::cases()),
    ),
    ...array_combine(
        array_map(fn (TemplateSlug $t) => "template {$t->value}", TemplateSlug::cases()),
        array_map(fn (TemplateSlug $t) => fn () => Fixtures\TemplateFixtures::get($t), TemplateSlug::cases()),
    ),
]);
