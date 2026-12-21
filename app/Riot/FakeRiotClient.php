<?php

declare(strict_types=1);

namespace App\Riot;

use App\Data\Enums\Platform;
use App\Data\Enums\Queue;
use App\Data\Enums\RiotRegion;
use App\Riot\Contracts\RiotClient;
use App\Riot\Dto\AccountDto;
use App\Riot\Dto\LeagueEntryDto;
use App\Riot\Dto\MatchDto;
use App\Riot\Dto\SummonerDto;
use App\Riot\Exceptions\RiotNotFound;
use Throwable;

/**
 * In-memory Riot API for tests (BR-003-4). Bound by default in tests/TestCase.php.
 *
 *   $riot = fakeRiot()->seedPlayer('Kaiser', 'LAN', Platform::LA1, puuid: 'p1');
 *   $riot->league('p1', Platform::LA1, [$riot->entry(Queue::RankedSolo, 'PLATINUM', 'II', 57, 120, 98)]);
 *   $riot->addMatch('p1', $riot->game('LA1_1', Queue::RankedSolo, 'p1', win: true, endedAt: ...));
 *   $riot->failNext(new RiotUnavailable('boom'), 'summonerByPuuid');
 */
final class FakeRiotClient implements RiotClient
{
    /** @var array<string, AccountDto> keyed by lower(gameName#tagLine) */
    private array $accountsByRiotId = [];

    /** @var array<string, AccountDto> */
    private array $accountsByPuuid = [];

    /** @var array<string, SummonerDto> keyed by "PLATFORM:puuid" */
    private array $summoners = [];

    /** @var array<string, list<LeagueEntryDto>> keyed by "PLATFORM:puuid" */
    private array $leagues = [];

    /** @var array<string, list<MatchDto>> keyed by puuid */
    private array $matches = [];

    /** @var array<string, list<Throwable>> keyed by method name ('*' = any) */
    private array $failures = [];

    /** @var array<string, int> */
    public array $calls = [];

    public function seedPlayer(
        string $gameName,
        string $tagLine,
        Platform $platform,
        string $puuid = 'puuid-1',
        int $level = 342,
        int $iconId = 4568,
    ): self {
        $account = new AccountDto($puuid, $gameName, $tagLine);
        $this->accountsByRiotId[mb_strtolower("{$gameName}#{$tagLine}")] = $account;
        $this->accountsByPuuid[$puuid] = $account;
        $this->summoners["{$platform->value}:{$puuid}"] = new SummonerDto($puuid, $iconId, $level);

        return $this;
    }

    /** The account exists in Riot but has no summoner on any platform. */
    public function seedAccountOnly(string $gameName, string $tagLine, string $puuid): self
    {
        $account = new AccountDto($puuid, $gameName, $tagLine);
        $this->accountsByRiotId[mb_strtolower("{$gameName}#{$tagLine}")] = $account;
        $this->accountsByPuuid[$puuid] = $account;

        return $this;
    }

    /** Simulate a rename (BR-003-5). */
    public function rename(string $puuid, string $gameName, string $tagLine): self
    {
        $old = $this->accountsByPuuid[$puuid] ?? null;
        if ($old !== null) {
            unset($this->accountsByRiotId[mb_strtolower("{$old->gameName}#{$old->tagLine}")]);
        }

        return $this->seedAccountOnly($gameName, $tagLine, $puuid);
    }

    public function summoner(string $puuid, Platform $platform, int $level, int $iconId): self
    {
        $this->summoners["{$platform->value}:{$puuid}"] = new SummonerDto($puuid, $iconId, $level);

        return $this;
    }

    /** @param  list<LeagueEntryDto>  $entries */
    public function league(string $puuid, Platform $platform, array $entries): self
    {
        $this->leagues["{$platform->value}:{$puuid}"] = $entries;

        return $this;
    }

    public function entry(Queue $queue, string $tier, string $rank, int $lp, int $wins, int $losses): LeagueEntryDto
    {
        return new LeagueEntryDto($queue->value, $tier, $rank, $lp, $wins, $losses);
    }

    public function addMatch(string $puuid, MatchDto ...$matches): self
    {
        foreach ($matches as $match) {
            $this->matches[$puuid][] = $match;
        }

        return $this;
    }

    public function game(string $matchId, Queue $queue, string $puuid, bool $win, int $endedAt, bool $remake = false, int $championId = 157): MatchDto
    {
        return new MatchDto($matchId, $queue->queueId(), $endedAt * 1000, $remake, [
            $puuid => ['win' => $win, 'championId' => $championId],
        ]);
    }

    /** The next call to $method ('*' = any method) throws $e. Queue several to fail repeatedly. */
    public function failNext(Throwable $e, string $method = '*'): self
    {
        $this->failures[$method][] = $e;

        return $this;
    }

    public function accountByRiotId(RiotRegion $region, string $gameName, string $tagLine): AccountDto
    {
        $this->track(__FUNCTION__);

        return $this->accountsByRiotId[mb_strtolower("{$gameName}#{$tagLine}")] ?? throw new RiotNotFound('Riot 404 on account-v1.by-riot-id.');
    }

    public function accountByPuuid(RiotRegion $region, string $puuid): AccountDto
    {
        $this->track(__FUNCTION__);

        return $this->accountsByPuuid[$puuid] ?? throw new RiotNotFound('Riot 404 on account-v1.by-puuid.');
    }

    public function summonerByPuuid(Platform $platform, string $puuid): SummonerDto
    {
        $this->track(__FUNCTION__);

        return $this->summoners["{$platform->value}:{$puuid}"] ?? throw new RiotNotFound('Riot 404 on summoner-v4.by-puuid.');
    }

    public function leagueEntriesByPuuid(Platform $platform, string $puuid): array
    {
        $this->track(__FUNCTION__);

        return $this->leagues["{$platform->value}:{$puuid}"] ?? [];
    }

    public function matchIdsByPuuid(RiotRegion $region, string $puuid, int $queueId, int $count, ?int $startTime = null): array
    {
        $this->track(__FUNCTION__);

        $games = array_filter(
            $this->matches[$puuid] ?? [],
            fn (MatchDto $m): bool => $m->queueId === $queueId && ($startTime === null || intdiv($m->gameEndTimestamp, 1000) >= $startTime),
        );
        usort($games, fn (MatchDto $a, MatchDto $b): int => $b->gameEndTimestamp <=> $a->gameEndTimestamp);

        return array_slice(array_map(fn (MatchDto $m): string => $m->matchId, $games), 0, $count);
    }

    public function match(RiotRegion $region, string $matchId): MatchDto
    {
        $this->track(__FUNCTION__);

        foreach ($this->matches as $games) {
            foreach ($games as $game) {
                if ($game->matchId === $matchId) {
                    return $game;
                }
            }
        }

        throw new RiotNotFound('Riot 404 on match-v5.match.');
    }

    public function callCount(string $method): int
    {
        return $this->calls[$method] ?? 0;
    }

    private function track(string $method): void
    {
        $this->calls[$method] = ($this->calls[$method] ?? 0) + 1;

        foreach ([$method, '*'] as $key) {
            if (! empty($this->failures[$key])) {
                throw array_shift($this->failures[$key]);
            }
        }
    }
}
