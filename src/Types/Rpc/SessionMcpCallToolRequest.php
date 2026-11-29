<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Parameters for calling a tool on a session MCP server.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SessionMcpCallToolRequest implements Arrayable
{
    /**
     * @param  mixed  $arguments  JSON-compatible tool arguments.
     */
    public function __construct(
        public string $serverName,
        public string $toolName,
        public mixed $arguments,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            serverName: Arr::string($data, 'serverName'),
            toolName: Arr::string($data, 'toolName'),
            arguments: $data['arguments'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'serverName' => $this->serverName,
            'toolName' => $this->toolName,
            'arguments' => $this->arguments,
        ];
    }
}
