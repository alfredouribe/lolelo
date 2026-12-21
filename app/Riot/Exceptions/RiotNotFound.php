<?php

declare(strict_types=1);

namespace App\Riot\Exceptions;

/** Riot answered 404 (unknown Riot ID / puuid / no summoner on that platform). */
final class RiotNotFound extends RiotException {}
