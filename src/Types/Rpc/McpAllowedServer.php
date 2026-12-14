<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Non-default server allowed by an MCP registry policy.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpAllowedServer implements Arrayable
{
    public function __construct(
        public string $name,
        public ?string $redactedNote = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: Arr::string($data, 'name'),
            redactedNote: isset($data['redactedNote']) ? Arr::string($data, 'redactedNote') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'redactedNote' => $this->redactedNote,
        ], fn ($value) => $value !== null);
    }
}
