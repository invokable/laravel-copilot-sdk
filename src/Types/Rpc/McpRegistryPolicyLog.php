<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\McpRegistryPolicyLogLevel;

/**
 * Log message from MCP registry policy resolution or filtering.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpRegistryPolicyLog implements Arrayable
{
    public function __construct(
        public McpRegistryPolicyLogLevel $level,
        public string $message,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            level: McpRegistryPolicyLogLevel::from(Arr::string($data, 'level')),
            message: Arr::string($data, 'message'),
        );
    }

    public function toArray(): array
    {
        return ['level' => $this->level->value, 'message' => $this->message];
    }
}
