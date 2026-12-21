<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Data\Players\PlayerData;
use App\Models\Player;
use App\Support\Riot\DataDragon;

/** Player → PlayerData (only for the widget's owner; never on the render domain, C-SEC-3). */
final class PlayerPresenter
{
    public function __construct(private readonly DataDragon $ddragon) {}

    public function data(Player $player): PlayerData
    {
        return new PlayerData(
            riotId: $player->riot_id,
            gameName: $player->game_name,
            tagLine: $player->tag_line,
            platform: $player->platform,
            region: $player->region,
            level: $player->summoner_level,
            iconUrl: $player->profile_icon_id !== null ? $this->ddragon->profileIconUrl($player->profile_icon_id) : null,
            lastSyncedAt: $player->last_synced_at?->utc()->format('Y-m-d\TH:i:s\Z'),
            lastSyncError: $player->last_sync_error,
        );
    }
}
