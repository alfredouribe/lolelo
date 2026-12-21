<?php

declare(strict_types=1);

namespace App\Riot\Exceptions;

/** The Riot ID exists but has no summoner on the requested platform (error key `platform`). */
final class NoSummonerOnPlatform extends RiotException {}
