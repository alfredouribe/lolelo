<?php

declare(strict_types=1);

namespace App\CustomCode;

/**
 * Which image URLs custom code may load (AC-009-02), for `src` and CSS url() alike: https on the
 * Riot/CommunityDragon hosts, or a small inline raster image. Never data:image/svg+xml (scripts
 * can hide there); inline SVG goes through the HTML sanitizer instead.
 */
final class UrlPolicy
{
    public const MAX_DATA_URL_BYTES = 32 * 1024;

    public static function allows(string $url): bool
    {
        $url = trim($url, " \t\n\r\f");

        // No escapes, whitespace or control characters a browser might read differently.
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\"\'<>`]/', $url) === 1) {
            return false;
        }

        if (str_starts_with(strtolower($url), 'data:')) {
            return strlen($url) <= self::MAX_DATA_URL_BYTES
                && preg_match('#^data:image/(png|jpeg|gif|webp);base64,[A-Za-z0-9+/]+={0,2}$#', $url) === 1;
        }

        $parts = parse_url($url);
        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }

        return in_array(strtolower($parts['host'] ?? ''), self::hosts(), true)
            && str_starts_with(substr($url, strlen('https://'.$parts['host'])), '/');
    }

    /** @return list<string> */
    public static function hosts(): array
    {
        /** @var list<string> $hosts */
        $hosts = config('custom_code.image_hosts');

        return $hosts;
    }
}
