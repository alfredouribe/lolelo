<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Enums\Division;
use App\Data\Enums\Queue;
use App\Data\Enums\Tier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Only inserted when (tier, division, lp, wins, losses) changed (data-model "rank_snapshots").
 *
 * @property int $id
 * @property int $player_id
 * @property Queue $queue
 * @property Tier|null $tier
 * @property Division|null $division
 * @property int $lp
 * @property int $wins
 * @property int $losses
 * @property Carbon $captured_at
 */
class RankSnapshot extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['player_id', 'queue', 'tier', 'division', 'lp', 'wins', 'losses', 'captured_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'queue' => Queue::class,
            'tier' => Tier::class,
            'division' => Division::class,
            'captured_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
