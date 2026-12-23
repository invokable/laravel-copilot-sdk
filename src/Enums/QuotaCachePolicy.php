<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

enum QuotaCachePolicy: string
{
    case DEFAULT = 'default';
    case CACHE_ONLY = 'cacheOnly';
    case REFRESH = 'refresh';
}
