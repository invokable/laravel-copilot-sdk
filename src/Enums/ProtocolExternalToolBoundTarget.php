<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * A host-bound session target a tool can act on.
 *
 * @experimental This enum is part of an experimental API and may change or be removed.
 */
enum ProtocolExternalToolBoundTarget: string
{
    /** The pull request the session host binds to the session. */
    case PullRequest = 'pullRequest';
}
