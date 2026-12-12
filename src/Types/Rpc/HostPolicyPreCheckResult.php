<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\HostPolicyPreCheckDecision;
use Revolution\Copilot\Types\HostPolicyPreCheckOptions;

readonly class HostPolicyPreCheckResult implements Arrayable
{
    public function __construct(
        public HostPolicyPreCheckDecision|string $decision,
        public int $policyRevision,
    ) {
        if (is_string($decision)) {
            HostPolicyPreCheckDecision::from($decision);
        }

        HostPolicyPreCheckOptions::validatePolicyRevision($policyRevision);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            decision: HostPolicyPreCheckDecision::from(Arr::string($data, 'decision')),
            policyRevision: Arr::integer($data, 'policyRevision'),
        );
    }

    public function toArray(): array
    {
        return [
            'decision' => $this->decision instanceof HostPolicyPreCheckDecision ? $this->decision->value : $this->decision,
            'policyRevision' => $this->policyRevision,
        ];
    }
}
