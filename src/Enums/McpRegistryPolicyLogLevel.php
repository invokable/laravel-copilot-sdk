<?php

declare(strict_types=1);

namespace Revolution\Copilot\Enums;

/**
 * Severity of an MCP registry policy log.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
enum McpRegistryPolicyLogLevel: string
{
    case Debug = 'debug';
    case Warning = 'warning';
}
