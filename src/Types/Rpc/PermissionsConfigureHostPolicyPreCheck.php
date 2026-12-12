<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Types\HostPolicyPreCheckOptions;

readonly class PermissionsConfigureHostPolicyPreCheck implements Arrayable
{
    public function __construct(
        public bool $enabled,
        public int $policyRevision,
    ) {
        HostPolicyPreCheckOptions::validatePolicyRevision($policyRevision);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            enabled: Arr::boolean($data, 'enabled'),
            policyRevision: Arr::integer($data, 'policyRevision'),
        );
    }

    public function toArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'policyRevision' => $this->policyRevision,
        ];
    }
}
