<?php

declare(strict_types=1);

namespace App\Support\Widgets;

use App\Models\Widget;

/** widgets.public_token: 32 random base62 chars (~190 bits), unique (AC-004-09, C-SEC-3). */
final class PublicToken
{
    public const LENGTH = 32;

    private const ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    public static function generate(): string
    {
        do {
            $token = self::random();
        } while (Widget::where('public_token', $token)->exists());

        return $token;
    }

    private static function random(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $token = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $token .= self::ALPHABET[random_int(0, $max)];
        }

        return $token;
    }

    /**
     * https://{render_domain}/w/{token}, with APP_URL's scheme (D-10) and,
     * when it has one, APP_URL's port (local `php artisan serve` on :8000).
     */
    public static function url(string $token): string
    {
        $appUrl = (string) config('app.url');
        $scheme = parse_url($appUrl, PHP_URL_SCHEME) ?: 'https';
        $port = parse_url($appUrl, PHP_URL_PORT);

        return $scheme.'://'.config('app.render_domain').($port ? ':'.$port : '').'/w/'.$token;
    }
}
