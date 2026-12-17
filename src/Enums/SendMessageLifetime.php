<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * Lifetime of a message in a sendMessages batch.
 *
 * @experimental
 */
enum SendMessageLifetime: string
{
    case Session = 'session';
    case Turn = 'turn';
}
