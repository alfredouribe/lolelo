<?php

declare(strict_types=1);

namespace App\Riot\RateLimiter;

use App\Riot\Exceptions\RiotRateLimited;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Central Riot rate limiter (AC-003-09). Limits are per routing host (la1, americas, …):
 * the application limit, and one limit per method. Both are learned from Riot's
 * X-App-Rate-Limit / X-Method-Rate-Limit headers ("20:1,100:120" = 20 per 1 s and 100 per 120 s);
 * until seen, the app limit is config('riot.default_app_limits').
 *
 * Counters are fixed windows in the cache store (Redis in production), so every worker and
 * web request shares them. A Riot 429 blocks the host (or host+method) for Retry-After seconds.
 */
final class RiotRateLimiter
{
    private const PREFIX = 'riot:ratelimit:';

    public function __construct(private readonly Cache $cache) {}

    /**
     * Reserve one call or fail fast.
     *
     * @throws RiotRateLimited
     */
    public function reserve(string $host, string $method): void
    {
        foreach ([$this->appScope($host), $this->methodScope($host, $method)] as $scope) {
            $blockedUntil = (int) $this->cache->get(self::PREFIX."block:{$scope}", 0);
            if ($blockedUntil > $this->now()) {
                throw new RiotRateLimited($blockedUntil - $this->now());
            }
        }

        $this->hit($this->appScope($host), $this->limits($this->appScope($host), (string) config('riot.default_app_limits')));
        $this->hit($this->methodScope($host, $method), $this->limits($this->methodScope($host, $method), ''));
    }

    /**
     * BR-006-3: true while more than $reserve (0..1) of every application window of $host is
     * still free and the host is not blocked. try.preview checks it so that visitors never eat
     * the quota that users' widgets need.
     */
    public function hasHeadroom(string $host, float $reserve): bool
    {
        $scope = $this->appScope($host);

        if ((int) $this->cache->get(self::PREFIX."block:{$scope}", 0) > $this->now()) {
            return false;
        }

        foreach ($this->limits($scope, (string) config('riot.default_app_limits')) as [$count, $seconds]) {
            $used = (int) $this->cache->get($this->countKey($scope, $seconds, intdiv($this->now(), $seconds)), 0);
            if ($used >= $count * (1 - $reserve)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Remember the limits Riot announces (X-App-Rate-Limit / X-Method-Rate-Limit) and align our
     * counters with the usage Riot reports (X-*-Rate-Limit-Count), so calls made before the limits
     * were known still count.
     */
    public function recordLimits(
        string $host,
        string $method,
        ?string $appLimits,
        ?string $methodLimits,
        ?string $appCounts = null,
        ?string $methodCounts = null,
    ): void {
        if ($appLimits) {
            $this->cache->forever(self::PREFIX."limits:{$this->appScope($host)}", $appLimits);
        }
        if ($methodLimits) {
            $this->cache->forever(self::PREFIX."limits:{$this->methodScope($host, $method)}", $methodLimits);
        }

        $this->syncCounts($this->appScope($host), $appCounts);
        $this->syncCounts($this->methodScope($host, $method), $methodCounts);
    }

    private function syncCounts(string $scope, ?string $counts): void
    {
        if (! $counts) {
            return;
        }

        $now = $this->now();
        foreach (self::parse($counts) as [$used, $seconds]) {
            $key = $this->countKey($scope, $seconds, intdiv($now, $seconds));
            if ((int) $this->cache->get($key, 0) < $used) {
                $this->cache->put($key, $used, $seconds + 1);
            }
        }
    }

    /**
     * Riot answered 429: block for Retry-After. X-Rate-Limit-Type "method" blocks only that method;
     * "application" (or missing) blocks the whole host; "service" (Riot-side) blocks nothing.
     */
    public function block(string $host, string $method, int $retryAfter, ?string $type): void
    {
        if ($type === 'service') {
            return;
        }

        $scope = $type === 'method' ? $this->methodScope($host, $method) : $this->appScope($host);
        $this->cache->put(self::PREFIX."block:{$scope}", $this->now() + $retryAfter, $retryAfter);
    }

    /**
     * @return list<array{0: int, 1: int}> [count, seconds] pairs
     */
    public static function parse(string $header): array
    {
        $limits = [];
        foreach (array_filter(array_map('trim', explode(',', $header))) as $pair) {
            [$count, $seconds] = array_pad(explode(':', $pair, 2), 2, '0');
            if ((int) $count > 0 && (int) $seconds > 0) {
                $limits[] = [(int) $count, (int) $seconds];
            }
        }

        return $limits;
    }

    /**
     * @param  list<array{0: int, 1: int}>  $limits
     *
     * @throws RiotRateLimited
     */
    private function hit(string $scope, array $limits): void
    {
        $now = $this->now();

        foreach ($limits as [$count, $seconds]) {
            $window = intdiv($now, $seconds);
            $key = $this->countKey($scope, $seconds, $window);

            $this->cache->add($key, 0, $seconds + 1);
            $used = (int) $this->cache->increment($key);

            if ($used > $count) {
                throw new RiotRateLimited(max(1, ($window + 1) * $seconds - $now));
            }
        }
    }

    /** @return list<array{0: int, 1: int}> */
    private function limits(string $scope, string $default): array
    {
        return self::parse((string) $this->cache->get(self::PREFIX."limits:{$scope}", $default));
    }

    private function countKey(string $scope, int $seconds, int $window): string
    {
        return self::PREFIX."count:{$scope}:{$seconds}:{$window}";
    }

    private function appScope(string $host): string
    {
        return "app:{$host}";
    }

    private function methodScope(string $host, string $method): string
    {
        return "method:{$host}:{$method}";
    }

    private function now(): int
    {
        return now()->getTimestamp();
    }
}
