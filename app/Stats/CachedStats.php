<?php

declare(strict_types=1);

namespace App\Stats;

/**
 * Cache entry stats:{platform}:{puuid}:{queue} (003 plan "Forma de la caché").
 * Raw, not localized (BR-003-2): labels are computed when reading.
 */
final readonly class CachedStats
{
    public function __construct(
        /** Unix timestamp: after it the entry is stale (still served, AC-003-04). */
        public int $freshUntil,
        /** ISO 8601 UTC of the sync that produced it. */
        public string $syncedAt,
        public string $gameName,
        public string $tagLine,
        public ?int $level,
        public ?int $iconId,
        public ?string $tier,
        public ?string $division,
        public ?int $lp,
        public int $wins,
        public int $losses,
        public int $streak,
    ) {}

    public function isFresh(int $now): bool
    {
        return $now <= $this->freshUntil;
    }

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return [
            'fresh_until' => $this->freshUntil,
            'synced_at' => $this->syncedAt,
            'game_name' => $this->gameName,
            'tag_line' => $this->tagLine,
            'level' => $this->level,
            'icon_id' => $this->iconId,
            'tier' => $this->tier,
            'division' => $this->division,
            'lp' => $this->lp,
            'wins' => $this->wins,
            'losses' => $this->losses,
            'streak' => $this->streak,
        ];
    }

    /** @param  array<string, mixed>  $a */
    public static function fromArray(array $a): self
    {
        $intOrNull = fn (string $k): ?int => isset($a[$k]) && is_numeric($a[$k]) ? (int) $a[$k] : null;
        $strOrNull = fn (string $k): ?string => isset($a[$k]) && is_string($a[$k]) && $a[$k] !== '' ? $a[$k] : null;

        return new self(
            freshUntil: (int) ($intOrNull('fresh_until') ?? 0),
            syncedAt: (string) ($strOrNull('synced_at') ?? ''),
            gameName: (string) ($strOrNull('game_name') ?? ''),
            tagLine: (string) ($strOrNull('tag_line') ?? ''),
            level: $intOrNull('level'),
            iconId: $intOrNull('icon_id'),
            tier: $strOrNull('tier'),
            division: $strOrNull('division'),
            lp: $intOrNull('lp'),
            wins: (int) ($intOrNull('wins') ?? 0),
            losses: (int) ($intOrNull('losses') ?? 0),
            streak: (int) ($intOrNull('streak') ?? 0),
        );
    }
}
