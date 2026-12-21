<?php

declare(strict_types=1);

namespace App\Riot\Exceptions;

/** Riot 5xx, timeout or unexpected response. */
final class RiotUnavailable extends RiotException {}
