<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Patch of permission policy fields to apply.
 */
readonly class PermissionsConfigureParams implements Arrayable
{
    public function __construct(
        public ?array $additionalContentExclusionPolicies = null,
        public ?bool $approveAllReadPermissionRequests = null,
        public ?bool $approveAllToolPermissionRequests = null,
        public ?array $paths = null,
        public ?array $rules = null,
        public ?array $urls = null,
        public PermissionsConfigureHostPolicyPreCheck|array|null $hostPolicyPreCheck = null,
        public ?bool $approveReadOnlyShellPermissionRequests = null,
        public DelegatedUserMessagesUpdate|array|null $delegatedUserMessages = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            additionalContentExclusionPolicies: $data['additionalContentExclusionPolicies'] ?? null,
            approveAllReadPermissionRequests: $data['approveAllReadPermissionRequests'] ?? null,
            approveAllToolPermissionRequests: $data['approveAllToolPermissionRequests'] ?? null,
            paths: $data['paths'] ?? null,
            rules: $data['rules'] ?? null,
            urls: $data['urls'] ?? null,
            hostPolicyPreCheck: isset($data['hostPolicyPreCheck'])
                ? ($data['hostPolicyPreCheck'] instanceof PermissionsConfigureHostPolicyPreCheck
                    ? $data['hostPolicyPreCheck']
                    : PermissionsConfigureHostPolicyPreCheck::fromArray($data['hostPolicyPreCheck']))
                : null,
            approveReadOnlyShellPermissionRequests: $data['approveReadOnlyShellPermissionRequests'] ?? null,
            delegatedUserMessages: isset($data['delegatedUserMessages'])
                ? ($data['delegatedUserMessages'] instanceof DelegatedUserMessagesUpdate
                    ? $data['delegatedUserMessages']
                    : DelegatedUserMessagesUpdate::fromArray($data['delegatedUserMessages']))
                : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'additionalContentExclusionPolicies' => $this->additionalContentExclusionPolicies,
            'approveAllReadPermissionRequests' => $this->approveAllReadPermissionRequests,
            'approveAllToolPermissionRequests' => $this->approveAllToolPermissionRequests,
            'paths' => $this->paths,
            'rules' => $this->rules,
            'urls' => $this->urls,
            'hostPolicyPreCheck' => is_array($this->hostPolicyPreCheck)
                ? PermissionsConfigureHostPolicyPreCheck::fromArray($this->hostPolicyPreCheck)->toArray()
                : $this->hostPolicyPreCheck?->toArray(),
            'approveReadOnlyShellPermissionRequests' => $this->approveReadOnlyShellPermissionRequests,
            'delegatedUserMessages' => is_array($this->delegatedUserMessages)
                ? DelegatedUserMessagesUpdate::fromArray($this->delegatedUserMessages)->toArray()
                : $this->delegatedUserMessages?->toArray(),
        ], fn ($value): bool => $value !== null);
    }
}
