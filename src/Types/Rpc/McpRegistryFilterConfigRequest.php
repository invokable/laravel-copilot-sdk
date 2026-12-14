<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Policy and opaque configuration to filter.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpRegistryFilterConfigRequest implements Arrayable
{
    /** @param mixed $config Opaque JSON MCP configuration */
    public function __construct(
        public McpRegistryPolicy $policy,
        public mixed $config,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            policy: McpRegistryPolicy::fromArray(Arr::array($data, 'policy')),
            config: $data['config'] ?? null,
        );
    }

    public function toArray(): array
    {
        return ['policy' => $this->policy->toArray(), 'config' => $this->config];
    }
}
