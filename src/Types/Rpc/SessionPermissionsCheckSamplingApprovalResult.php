<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Standing sampling approval under the session's current permission policy.
 *
 * @experimental
 */
readonly class SessionPermissionsCheckSamplingApprovalResult implements Arrayable
{
    public function __construct(
        public bool $approved,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            approved: Arr::boolean($data, 'approved'),
        );
    }

    public function toArray(): array
    {
        return [
            'approved' => $this->approved,
        ];
    }
}
