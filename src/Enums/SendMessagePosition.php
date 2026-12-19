<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * Placement of a host instruction sent with sendMessages.
 *
 * @experimental
 */
enum SendMessagePosition: string
{
    /** Before the existing conversation, after the runtime system prefix. Requires turn lifetime. */
    case Start = 'start';

    /** In the appended portion, in submitted batch order. */
    case End = 'end';
}
