<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Enums\Queue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One ranked game of a player, used for streaks (data-model "match_results", D-06).
 *
 * @property int $id
 * @property int $player_id
 * @property string $match_id
 * @property Queue $queue
 * @property bool $win
 * @property bool $remake
 * @property int|null $champion_id
 * @property Carbon $played_at
 */
class MatchResult extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['player_id', 'match_id', 'queue', 'win', 'remake', 'champion_id', 'played_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'queue' => Queue::class,
            'win' => 'boolean',
            'remake' => 'boolean',
            'played_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
