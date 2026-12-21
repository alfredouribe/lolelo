<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A saved version of a widget's code (CR-004, AC-007-13). Only the last
 * {@see WidgetCodeRevision::KEEP} per widget are kept.
 *
 * @property int $id
 * @property string $widget_id
 * @property string $custom_html
 * @property string $custom_css
 * @property int $size_bytes
 * @property Carbon $created_at
 * @property-read Widget $widget
 */
class WidgetCodeRevision extends Model
{
    public const KEEP = 20;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['custom_html', 'custom_css', 'size_bytes'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<Widget, $this> */
    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class);
    }
}
