<?php

declare(strict_types=1);

namespace App\Riot\Exceptions;

use RuntimeException;

/** Base of Riot domain exceptions. Messages never contain the API key (AC-003-14). */
abstract class RiotException extends RuntimeException {}
