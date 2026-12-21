<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Enums\ErrorCode;
use App\Data\Enums\Platform;
use App\Data\Enums\RiotRegion;
use App\Render\WidgetRenderer;
use Database\Factories\PlayerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A LoL player followed by widgets: internal shared cache, no owner (CR-002, data-model "players").
 *
 * @property int $id
 * @property string $puuid
 * @property string $game_name
 * @property string $tag_line
 * @property Platform $platform
 * @property RiotRegion $region
 * @property int|null $profile_icon_id
 * @property int|null $summoner_level
 * @property Carbon|null $last_synced_at
 * @property ErrorCode|null $last_sync_error
 * @property Carbon|null $last_looked_up_at
 * @property-read string $riot_id
 */
class Player extends Model
{
    /** @use HasFactory<PlayerFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'puuid',
        'game_name',
        'tag_line',
        'platform',
        'region',
        'profile_icon_id',
        'summoner_level',
        'last_synced_at',
        'last_sync_error',
        'last_looked_up_at',
    ];

    /** @var list<string> */
    protected $hidden = ['puuid'];

    /** The render cache keeps last_sync_error (pending vs unavailable): drop it when it changes. */
    protected static function booted(): void
    {
        static::saved(function (Player $player): void {
            if ($player->wasChanged('last_sync_error')) {
                $player->widgets()->pluck('public_token')->each(fn (string $token) => WidgetRenderer::forget($token));
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'region' => RiotRegion::class,
            'last_sync_error' => ErrorCode::class,
            'last_synced_at' => 'datetime',
            'last_looked_up_at' => 'datetime',
        ];
    }

    public function getRiotIdAttribute(): string
    {
        return "{$this->game_name}#{$this->tag_line}";
    }

    /** @return HasMany<RankSnapshot, $this> */
    public function rankSnapshots(): HasMany
    {
        return $this->hasMany(RankSnapshot::class);
    }

    /** @return HasMany<Widget, $this> */
    public function widgets(): HasMany
    {
        return $this->hasMany(Widget::class);
    }

    /** @return HasMany<MatchResult, $this> */
    public function matchResults(): HasMany
    {
        return $this->hasMany(MatchResult::class);
    }
}
