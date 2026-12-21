<?php

declare(strict_types=1);

namespace App\Actions\Landing;

use App\Actions\Players\ResolvePlayer;
use App\Data\Enums\Locale;
use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\RiotRegion;
use App\Data\Fixtures\TemplateFixtures;
use App\Data\Landing\TryPreviewRequestData;
use App\Data\Landing\TryPreviewResponseData;
use App\Models\Template;
use App\Riot\Contracts\RiotClient;
use App\Riot\Exceptions\NoSummonerOnPlatform;
use App\Riot\Exceptions\RiotNotFound;
use App\Riot\Exceptions\RiotRateLimited;
use App\Riot\Exceptions\RiotUnavailable;
use App\Riot\RateLimiter\RiotRateLimiter;
use App\Stats\CachedStats;
use App\Stats\VariablesBuilder;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * try.preview (AC-006-04): a visitor's real stats without an account. Synchronous
 * account-v1 (cached 10 min, shared with ResolvePlayer) + summoner-v4 + league-v4 (cached 5 min
 * per puuid + queue), no match-v5 (streak = 0). Writes nothing to the database and dispatches
 * no SyncPlayerJob (BR-006-2).
 */
final class BuildTryPreview
{
    public function __construct(
        private readonly RiotClient $riot,
        private readonly ResolvePlayer $resolver,
        private readonly RiotRateLimiter $limiter,
        private readonly VariablesBuilder $builder,
        private readonly Cache $cache,
    ) {}

    /**
     * @throws RiotNotFound unknown Riot ID
     * @throws NoSummonerOnPlatform
     * @throws RiotRateLimited Riot's limit, or our reserve for widgets (BR-006-3)
     * @throws RiotUnavailable Riot down or the 6 s budget ran out
     */
    public function handle(TryPreviewRequestData $request, Locale $locale): TryPreviewResponseData
    {
        $deadline = microtime(true) + (float) config('landing.try_timeout_seconds');
        $platform = $request->platform;

        $accountKey = 'riot:account:'.$platform->value.':'.mb_strtolower("{$request->gameName}#{$request->tagLine}");
        if (! $this->cache->has($accountKey)) {
            $this->guardHeadroom(self::accountHost($platform->region()));
        }
        $account = $this->resolver->account($request->gameName, $request->tagLine, $platform);

        $statsKey = "try:stats:{$platform->value}:{$account['puuid']}:{$request->queue->value}";
        $raw = $this->cache->get($statsKey);

        if (! is_array($raw)) {
            $raw = $this->fetchStats($account, $platform, $request->queue, $deadline);
            $this->cache->put($statsKey, $raw, (int) config('landing.try_stats_ttl'));
        }

        return new TryPreviewResponseData(
            templateSlug: $request->templateSlug,
            config: Template::query()->where('slug', $request->templateSlug->value)->first()->default_config
                ?? TemplateFixtures::defaultConfig($request->templateSlug),
            variables: $this->builder->build(CachedStats::fromArray($raw), $request->queue, $locale),
        );
    }

    /**
     * @param  array{puuid: string, gameName: string, tagLine: string}  $account
     * @return array<string, int|string|null> CachedStats::toArray() shape
     */
    private function fetchStats(array $account, Platform $platform, Queue $queue, float $deadline): array
    {
        $host = strtolower($platform->value);

        $this->guardDeadline($deadline);
        $this->guardHeadroom($host);
        try {
            $summoner = $this->riot->summonerByPuuid($platform, $account['puuid']);
        } catch (RiotNotFound) {
            throw new NoSummonerOnPlatform("No summoner on {$platform->value}.");
        }

        $this->guardDeadline($deadline);
        $entry = null;
        foreach ($this->riot->leagueEntriesByPuuid($platform, $account['puuid']) as $candidate) {
            if ($candidate->queueType === $queue->value) {
                $entry = $candidate;
            }
        }

        return (new CachedStats(
            freshUntil: now()->getTimestamp() + (int) config('landing.try_stats_ttl'),
            syncedAt: now()->utc()->format('Y-m-d\TH:i:s\Z'),
            gameName: $account['gameName'],
            tagLine: $account['tagLine'],
            level: $summoner->summonerLevel,
            iconId: $summoner->profileIconId,
            tier: $entry?->tier,
            division: $entry?->rank,
            lp: $entry?->leaguePoints,
            wins: $entry->wins ?? 0,
            losses: $entry->losses ?? 0,
            streak: 0,
        ))->toArray();
    }

    private function guardHeadroom(string $host): void
    {
        if (! $this->limiter->hasHeadroom($host, (float) config('landing.riot_reserve'))) {
            throw new RiotRateLimited(60);
        }
    }

    private function guardDeadline(float $deadline): void
    {
        if (microtime(true) > $deadline) {
            throw new RiotUnavailable('try.preview time budget exceeded.');
        }
    }

    /** Same routing as HttpRiotClient: account-v1 has no SEA cluster. */
    private static function accountHost(RiotRegion $region): string
    {
        return $region === RiotRegion::Sea ? RiotRegion::Asia->value : $region->value;
    }
}
