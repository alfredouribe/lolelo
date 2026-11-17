<?php

declare(strict_types=1);

namespace App\Data\Enums;

enum ErrorCode: string
{
    case ValidationFailed = 'VALIDATION_FAILED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case RateLimited = 'RATE_LIMITED';
    case WidgetNotFound = 'WIDGET_NOT_FOUND';
    case RiotAccountNotFound = 'RIOT_ACCOUNT_NOT_FOUND';
    case RiotAccountAlreadyLinked = 'RIOT_ACCOUNT_ALREADY_LINKED';
    case RiotAccountLimitReached = 'RIOT_ACCOUNT_LIMIT_REACHED';
    case WidgetLimitReached = 'WIDGET_LIMIT_REACHED';
    case RiotRateLimited = 'RIOT_RATE_LIMITED';
    case RiotUnavailable = 'RIOT_UNAVAILABLE';
    case VerificationNotStarted = 'VERIFICATION_NOT_STARTED';
    case VerificationExpired = 'VERIFICATION_EXPIRED';
    case VerificationIconMismatch = 'VERIFICATION_ICON_MISMATCH';
    case VerificationTaken = 'VERIFICATION_TAKEN';
}
