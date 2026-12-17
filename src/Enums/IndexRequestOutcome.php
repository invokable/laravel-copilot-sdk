<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/** @experimental */
enum IndexRequestOutcome: string
{
    case Queued = 'queued';
    case AlreadyIndexed = 'alreadyIndexed';
    case NotIndexable = 'notIndexable';
    case Refused = 'refused';
    case Unavailable = 'unavailable';
    case NoRepository = 'noRepository';
}
