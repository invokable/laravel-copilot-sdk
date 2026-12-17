<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * Role of a message in a sendMessages batch.
 *
 * @experimental
 */
enum SendMessageRole: string
{
    case User = 'user';
    case System = 'system';
    case Developer = 'developer';
}
