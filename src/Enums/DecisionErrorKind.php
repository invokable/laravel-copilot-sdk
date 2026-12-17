<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/** @experimental */
enum DecisionErrorKind: string
{
    case NotEnabled = 'notEnabled';
    case NoModel = 'noModel';
    case Unauthenticated = 'unauthenticated';
    case InvalidRequest = 'invalidRequest';
    case TooLarge = 'tooLarge';
    case UpstreamProtocol = 'upstreamProtocol';
    case RateLimited = 'rateLimited';
    case Timeout = 'timeout';
    case Unavailable = 'unavailable';
    case Overloaded = 'overloaded';
}
