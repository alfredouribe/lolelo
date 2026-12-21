<?php

declare(strict_types=1);

namespace App\Data\Players;

use App\Data\Enums\WidgetStatus;
use App\Data\Riot\WidgetVariablesData;
use Spatie\LaravelData\Data;

/** JSON response of players.lookup. Same cache semantics as the render (status/variables). */
final class PlayerLookupData extends Data
{
    public function __construct(
        public PlayerData $player,
        public WidgetStatus $status,
        public ?WidgetVariablesData $variables,
    ) {}
}
