<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Enums\Queue;
use App\Data\Widgets\WidgetConfigData;
use App\Render\WidgetRenderer;
use Database\Factories\WidgetFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A user's overlay: follows one player (CR-002) with one template. The id is shown only to the
 * owner; OBS uses public_token (C-SEC-3).
 *
 * @property string $id
 * @property int $user_id
 * @property int $player_id
 * @property int|null $template_id
 * @property string $name
 * @property string $public_token
 * @property Queue $queue
 * @property WidgetConfigData $config
 * @property string|null $custom_html
 * @property string|null $custom_css
 * @property string|null $compiled_html
 * @property string|null $compiled_css
 * @property array<string, mixed>|null $compiled_ast
 * @property int $code_revision
 * @property bool $is_active
 * @property Carbon|null $last_viewed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User $user
 * @property-read Player $player
 * @property-read Template|null $template
 * @property-read Collection<int, WidgetCodeRevision> $codeRevisions
 */
class Widget extends Model
{
    /** @use HasFactory<WidgetFactory> */
    use HasFactory;

    use HasUuids;

    /** Phase 1 limit (BR-004-1, LimitsData.maxWidgets). */
    public const MAX_PER_USER = 20;

    /** @var list<string> */
    protected $fillable = ['player_id', 'template_id', 'name', 'public_token', 'queue', 'config', 'is_active', 'last_viewed_at'];

    /** @var list<string> */
    protected $hidden = ['public_token', 'custom_html', 'custom_css', 'compiled_html', 'compiled_css', 'compiled_ast'];

    /** Drop the render cache (AC-005-10: a regenerated token answers 404 at once). */
    protected static function booted(): void
    {
        static::saved(function (Widget $widget): void {
            $old = $widget->getOriginal('public_token');
            if (is_string($old) && $old !== '') {
                WidgetRenderer::forget($old);
            }
            WidgetRenderer::forget($widget->public_token);
        });

        static::deleted(fn (Widget $widget) => WidgetRenderer::forget($widget->public_token));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'queue' => Queue::class,
            'config' => WidgetConfigData::class,
            'compiled_ast' => 'array',
            'code_revision' => 'integer',
            'is_active' => 'boolean',
            'last_viewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /** @return BelongsTo<Template, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    /** @return HasMany<WidgetCodeRevision, $this> */
    public function codeRevisions(): HasMany
    {
        return $this->hasMany(WidgetCodeRevision::class);
    }

    /** CR-004 / BR-007-1: no template means the widget draws its own code. */
    public function isCustom(): bool
    {
        return $this->template_id === null;
    }
}
