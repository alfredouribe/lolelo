<?php

declare(strict_types=1);

namespace App\Actions\Players;

use App\Data\Enums\Platform;
use App\Models\Player;
use App\Riot\Contracts\RiotClient;
use App\Riot\Exceptions\NoSummonerOnPlatform;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Riot ID + platform → Player (AC-003-11, AC-004-22). account-v1 results are cached 10 min
 * (riot:account:{platform}:{gameName#tagLine}); a new player costs one summoner-v4 call.
 * Players are a shared cache: the same Riot ID always resolves to the same row.
 */
final class ResolvePlayer
{
    public function __construct(
        private readonly RiotClient $riot,
        private readonly Cache $cache,
    ) {}

    /**
     * Contract rule: trim both parts, drop a leading "#" from the tag.
     *
     * @return array{0: string, 1: string}
     */
    public static function normalize(string $gameName, string $tagLine): array
    {
        return [trim($gameName), ltrim(trim($tagLine), '#')];
    }

    /**
     * @throws RiotNotFound unknown Riot ID
     * @throws NoSummonerOnPlatform
     * @throws RiotRateLimited
     * @throws RiotUnavailable
     */
    public function handle(string $gameName, string $tagLine, Platform $platform, bool $lookedUp = true): Player
    {
        [$gameName, $tagLine] = self::normalize($gameName, $tagLine);

        $account = $this->account($gameName, $tagLine, $platform);

        $player = Player::where('puuid', $account['puuid'])->where('platform', $platform->value)->first();

        if ($player === null) {
            try {
                $summoner = $this->riot->summonerByPuuid($platform, $account['puuid']);
            } catch (RiotNotFound) {
                throw new NoSummonerOnPlatform("No summoner on {$platform->value}.");
            }

            $player = Player::createOrFirst(
                ['puuid' => $account['puuid'], 'platform' => $platform],
                [
                    'game_name' => $account['gameName'],
                    'tag_line' => $account['tagLine'],
                    'region' => $platform->region(),
                    'profile_icon_id' => $summoner->profileIconId,
                    'summoner_level' => $summoner->summonerLevel,
                ],
            );
        }

        $player->fill(['game_name' => $account['gameName'], 'tag_line' => $account['tagLine']]);
        if ($lookedUp) {
            $player->last_looked_up_at = now();
        }
        $player->save();

        return $player;
    }

    /**
     * account-v1 by Riot ID, cached `riot.account_cache_ttl` (also used by try.preview).
     *
     * @return array{puuid: string, gameName: string, tagLine: string}
     *
     * @throws RiotNotFound
     * @throws RiotRateLimited
     * @throws RiotUnavailable
     */
    public function account(string $gameName, string $tagLine, Platform $platform): array
    {
        $key = 'riot:account:'.$platform->value.':'.mb_strtolower("{$gameName}#{$tagLine}");

        $cached = $this->cache->get($key);
        if (is_array($cached) && isset($cached['puuid'], $cached['gameName'], $cached['tagLine'])) {
            return $cached;
        }

        $dto = $this->riot->accountByRiotId($platform->region(), $gameName, $tagLine);
        $account = ['puuid' => $dto->puuid, 'gameName' => $dto->gameName, 'tagLine' => $dto->tagLine];

        $this->cache->put($key, $account, (int) config('riot.account_cache_ttl'));

        return $account;
    }
}
