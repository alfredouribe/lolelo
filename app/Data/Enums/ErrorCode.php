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
    case WidgetLimitReached = 'WIDGET_LIMIT_REACHED';
    case RiotRateLimited = 'RIOT_RATE_LIMITED';
    case RiotUnavailable = 'RIOT_UNAVAILABLE';
    /** CR-004: global custom-code kill switch is off (503). */
    case CustomCodeDisabled = 'CUSTOM_CODE_DISABLED';
    /** CR-004: internal; compile errors travel as CodeDiagnosticData. */
    case TemplateInvalid = 'TEMPLATE_INVALID';
}
