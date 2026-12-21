<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Enums\TemplateSlug;
use App\Data\Widgets\WidgetConfigData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Widget design. Phase 1: only system templates rendered by React components (D-04), html/css null.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $description
 * @property bool $is_system
 * @property WidgetConfigData $default_config
 * @property int $version
 */
class Template extends Model
{
    /** @var list<string> */
    protected $fillable = ['slug', 'name', 'description', 'is_system', 'html', 'css', 'default_config', 'version'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'default_config' => WidgetConfigData::class,
            'version' => 'integer',
        ];
    }

    public function templateSlug(): ?TemplateSlug
    {
        return TemplateSlug::tryFrom($this->slug);
    }

    /** @return HasMany<Widget, $this> */
    public function widgets(): HasMany
    {
        return $this->hasMany(Widget::class);
    }
}
