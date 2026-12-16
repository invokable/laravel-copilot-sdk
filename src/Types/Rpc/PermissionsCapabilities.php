<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Permission modes available under the session's feature and managed permission policy.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class PermissionsCapabilities implements Arrayable
{
    /**
     * @param  bool  $assistedApproval  Whether LLM-assisted approval is enabled for this session.
     * @param  bool  $bypassPermissions  Whether managed policy currently permits unconditional approval. Stays true while managed policy is still resolving.
     */
    public function __construct(
        public bool $assistedApproval,
        public bool $bypassPermissions,
        public ?bool $hostPolicyPreCheck = null,
        public ?bool $delegatedUserMessages = null,
        public ?bool $boundTargets = null,
        public ?bool $authorityGrants = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            assistedApproval: Arr::boolean($data, 'assistedApproval'),
            bypassPermissions: Arr::boolean($data, 'bypassPermissions'),
            hostPolicyPreCheck: isset($data['hostPolicyPreCheck']) ? Arr::boolean($data, 'hostPolicyPreCheck') : null,
            delegatedUserMessages: isset($data['delegatedUserMessages']) ? Arr::boolean($data, 'delegatedUserMessages') : null,
            boundTargets: isset($data['boundTargets']) ? Arr::boolean($data, 'boundTargets') : null,
            authorityGrants: isset($data['authorityGrants']) ? Arr::boolean($data, 'authorityGrants') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'assistedApproval' => $this->assistedApproval,
            'bypassPermissions' => $this->bypassPermissions,
            'hostPolicyPreCheck' => $this->hostPolicyPreCheck,
            'delegatedUserMessages' => $this->delegatedUserMessages,
            'boundTargets' => $this->boundTargets,
            'authorityGrants' => $this->authorityGrants,
        ], fn ($value): bool => $value !== null);
    }
}
