<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\McpRegistryPolicyFilterKind;

/**
 * Resolved MCP registry policy to pass unchanged to the config filter.
 *
 * @experimental
 *
 * @internal Internal SDK API; not part of the public surface.
 */
readonly class McpRegistryPolicy implements Arrayable
{
    /** @param list<string> $registryUrls */
    public function __construct(
        public McpRegistryPolicyFilterKind $filterKind,
        public string $outcome,
        public array $registryUrls,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            filterKind: McpRegistryPolicyFilterKind::from(Arr::string($data, 'filterKind')),
            outcome: Arr::string($data, 'outcome'),
            registryUrls: Arr::array($data, 'registryUrls'),
        );
    }

    public function toArray(): array
    {
        return [
            'filterKind' => $this->filterKind->value,
            'outcome' => $this->outcome,
            'registryUrls' => $this->registryUrls,
        ];
    }
}
