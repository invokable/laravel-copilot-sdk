<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Patch of permission policy fields to apply.
 */
readonly class PermissionsConfigureParams implements Arrayable
{
    /**
     * @param  AuthorityGrantsUpdate|array|null  $authorityGrants  Full replacement snapshot, limited to 64 grants and 16 KiB. Requires the capability flag; omit to leave unchanged, use an empty grants list to clear, and do not combine with authenticatedAuthority, rules, paths, urls, approveAllToolPermissionRequests, approveAllReadPermissionRequests, approveReadOnlyShellPermissionRequests, or assistedApprovalContext.
     *
     * @experimental
     */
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
        public ?string $assistedApprovalInstructions = null,
        public PermissionsConfigureAssistedApprovalContext|array|null $assistedApprovalContext = null,
        public AuthenticatedAuthorityUpdate|array|null $authenticatedAuthority = null,
        public ?bool $hostPolicyPermissionHandler = null,
        public BoundTargetsUpdate|array|null $boundTargets = null,
        public AuthorityGrantsUpdate|array|null $authorityGrants = null,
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
            assistedApprovalInstructions: $data['assistedApprovalInstructions'] ?? null,
            assistedApprovalContext: isset($data['assistedApprovalContext'])
                ? ($data['assistedApprovalContext'] instanceof PermissionsConfigureAssistedApprovalContext
                    ? $data['assistedApprovalContext']
                    : PermissionsConfigureAssistedApprovalContext::fromArray($data['assistedApprovalContext']))
                : null,
            authenticatedAuthority: isset($data['authenticatedAuthority'])
                ? ($data['authenticatedAuthority'] instanceof AuthenticatedAuthorityUpdate
                    ? $data['authenticatedAuthority']
                    : AuthenticatedAuthorityUpdate::fromArray($data['authenticatedAuthority']))
                : null,
            hostPolicyPermissionHandler: $data['hostPolicyPermissionHandler'] ?? null,
            boundTargets: isset($data['boundTargets'])
                ? ($data['boundTargets'] instanceof BoundTargetsUpdate
                    ? $data['boundTargets']
                    : BoundTargetsUpdate::fromArray($data['boundTargets']))
                : null,
            authorityGrants: isset($data['authorityGrants'])
                ? ($data['authorityGrants'] instanceof AuthorityGrantsUpdate
                    ? $data['authorityGrants']
                    : AuthorityGrantsUpdate::fromArray($data['authorityGrants']))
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
            'assistedApprovalInstructions' => $this->assistedApprovalInstructions,
            'assistedApprovalContext' => is_array($this->assistedApprovalContext)
                ? PermissionsConfigureAssistedApprovalContext::fromArray($this->assistedApprovalContext)->toArray()
                : $this->assistedApprovalContext?->toArray(),
            'authenticatedAuthority' => is_array($this->authenticatedAuthority)
                ? AuthenticatedAuthorityUpdate::fromArray($this->authenticatedAuthority)->toArray()
                : $this->authenticatedAuthority?->toArray(),
            'hostPolicyPermissionHandler' => $this->hostPolicyPermissionHandler,
            'boundTargets' => is_array($this->boundTargets)
                ? BoundTargetsUpdate::fromArray($this->boundTargets)->toArray()
                : $this->boundTargets?->toArray(),
            'authorityGrants' => is_array($this->authorityGrants)
                ? AuthorityGrantsUpdate::fromArray($this->authorityGrants)->toArray()
                : $this->authorityGrants?->toArray(),
        ], fn ($value): bool => $value !== null);
    }
}
