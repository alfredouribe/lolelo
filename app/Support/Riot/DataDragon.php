<?php

declare(strict_types=1);

namespace App\Support\Riot;

use App\Data\Enums\Tier;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Data Dragon version (AC-003-13) and asset URLs. The current version is cached 6 h; if Data Dragon
 * fails we use the last version we knew, then config('riot.ddragon_fallback_version').
 */
final class DataDragon
{
    private const KEY = 'ddragon:version';

    private const LAST_KNOWN_KEY = 'ddragon:version:last';

    private ?string $memo = null;

    public function __construct(private readonly Cache $cache) {}

    public function version(): string
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        $cached = $this->cache->get(self::KEY);
        if (is_string($cached) && $cached !== '') {
            return $this->memo = $cached;
        }

        try {
            $versions = Http::timeout(3)->get('https://ddragon.leagueoflegends.com/api/versions.json')->throw()->json();
            $version = is_array($versions) && is_string($versions[0] ?? null) ? $versions[0] : null;
        } catch (Throwable $e) {
            Log::warning('Data Dragon version lookup failed', ['error' => $e::class]);
            $version = null;
        }

        if ($version === null) {
            $last = $this->cache->get(self::LAST_KNOWN_KEY);

            return $this->memo = is_string($last) && $last !== '' ? $last : (string) config('riot.ddragon_fallback_version');
        }

        $this->cache->put(self::KEY, $version, (int) config('riot.ddragon_version_ttl'));
        $this->cache->forever(self::LAST_KNOWN_KEY, $version);

        return $this->memo = $version;
    }

    public function profileIconUrl(int $iconId): string
    {
        return "https://ddragon.leagueoflegends.com/cdn/{$this->version()}/img/profileicon/{$iconId}.png";
    }

    /**
     * Flat vector crest (~2 KB SVG). The big ranked-emblem PNGs are 2560×1440 with the emblem in a
     * fifth of the canvas: too heavy for OBS and tiny once fitted.
     */
    public function emblemUrl(Tier $tier): string
    {
        return 'https://raw.communitydragon.org/latest/plugins/rcp-fe-lol-static-assets/global/default/images/ranked-mini-crests/'
            .strtolower($tier->value).'.svg';
    }
}
