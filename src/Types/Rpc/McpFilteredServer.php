<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Server blocked by an MCP registry policy.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpFilteredServer implements Arrayable
{
    public function __construct(
        public string $name,
        public string $reason,
        public ?string $redactedReason = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: Arr::string($data, 'name'),
            reason: Arr::string($data, 'reason'),
            redactedReason: isset($data['redactedReason']) ? Arr::string($data, 'redactedReason') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'reason' => $this->reason,
            'redactedReason' => $this->redactedReason,
        ], fn ($value) => $value !== null);
    }
}
