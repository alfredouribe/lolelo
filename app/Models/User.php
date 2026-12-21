<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\Enums\Locale;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * specs/data-model.md "users". Google is the only login method (BR-001-4): no password.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $avatar_url
 * @property string $google_id
 * @property Locale $locale
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'avatar_url',
        'google_id',
        'locale',
    ];

    /** @var list<string> */
    protected $hidden = [
        'google_id',
        'remember_token',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'locale' => 'es',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
        ];
    }

    /** @return HasMany<Widget, $this> */
    public function widgets(): HasMany
    {
        return $this->hasMany(Widget::class);
    }

    /** Google accounts have no password; keeps Authenticatable happy. */
    public function getAuthPassword(): string
    {
        return '';
    }
}
