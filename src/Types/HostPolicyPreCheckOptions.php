<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Support\CancellationToken;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckRequest;
use Revolution\Copilot\Types\Rpc\HostPolicyPreCheckResult;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class HostPolicyPreCheckOptions implements Arrayable
{
    /**
     * @param  Closure(HostPolicyPreCheckRequest, array{signal: CancellationToken}): (HostPolicyPreCheckResult|array)  $onRequest
     */
    public function __construct(
        public int $policyRevision,
        public Closure $onRequest,
    ) {
        self::validatePolicyRevision($policyRevision);
    }

    public static function validatePolicyRevision(int $policyRevision): void
    {
        if ($policyRevision < 0 || $policyRevision > 9007199254740991) {
            throw new \InvalidArgumentException('policyRevision must be an integer between 0 and 9007199254740991.');
        }
    }

    public static function fromArray(array $data): self
    {
        if (! ($data['onRequest'] ?? null) instanceof Closure) {
            throw new \InvalidArgumentException('onRequest must be a Closure.');
        }

        return new self(
            policyRevision: Arr::integer($data, 'policyRevision'),
            onRequest: $data['onRequest'],
        );
    }

    public function toArray(): array
    {
        return [
            'policyRevision' => $this->policyRevision,
            'onRequest' => $this->onRequest,
        ];
    }
}
