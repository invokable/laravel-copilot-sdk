<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * How an MCP registry policy filters servers.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
enum McpRegistryPolicyFilterKind: string
{
    case Noop = 'noop';
    case BlockAll = 'block_all';
    case Registry = 'registry';
}
