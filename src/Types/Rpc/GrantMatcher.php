<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\ProtocolExternalToolBoundTarget;

/**
 * Structured predicate selecting the tool calls covered by an authority grant.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class GrantMatcher implements Arrayable
{
    /**
     * @param  string  $kind  One of tool_args, bound_target, resource_handle, or shell_programs.
     * @param  array<string, ExactArgValue|array>|null  $exactArgs  Exact scalar argument matches; allow requires exact key-set equality and attest permits a subset.
     * @param  ProtocolExternalToolBoundTarget|string|null  $targetKind  Currently pullRequest; the call must act on this host-bound target.
     * @param  list<string>|null  $toolNames  Optional custom tool allowlist for a bound_target matcher.
     * @param  string|null  $providerId  Owning canvas extension identifier for resource_handle.
     * @param  string|null  $resourceId  Provider-local canvas identifier for resource_handle.
     * @param  string|null  $instanceId  Live open canvas instance identifier for resource_handle.
     * @param  list<string>|null  $actions  Optional canvas action allowlist for resource_handle.
     * @param  list<string>|null  $programs  One to sixteen unique ASCII program names of 1..64 characters matching [A-Za-z0-9._-], matched case-insensitively against command basenames with optional .exe stripped.
     */
    public function __construct(
        public string $kind,
        public ?string $toolName = null,
        public ?array $exactArgs = null,
        public ProtocolExternalToolBoundTarget|string|null $targetKind = null,
        public ?array $toolNames = null,
        public ?string $providerId = null,
        public ?string $resourceId = null,
        public ?string $instanceId = null,
        public ?array $actions = null,
        public ?array $programs = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $targetKind = $data['targetKind'] ?? null;

        return new self(
            kind: Arr::string($data, 'kind'),
            toolName: isset($data['toolName']) ? Arr::string($data, 'toolName') : null,
            exactArgs: isset($data['exactArgs'])
                ? array_map(
                    static fn ($value) => $value instanceof ExactArgValue ? $value : ExactArgValue::fromArray($value),
                    Arr::array($data, 'exactArgs'),
                )
                : null,
            targetKind: is_string($targetKind) ? (ProtocolExternalToolBoundTarget::tryFrom($targetKind) ?? $targetKind) : null,
            toolNames: isset($data['toolNames']) ? Arr::array($data, 'toolNames') : null,
            providerId: isset($data['providerId']) ? Arr::string($data, 'providerId') : null,
            resourceId: isset($data['resourceId']) ? Arr::string($data, 'resourceId') : null,
            instanceId: isset($data['instanceId']) ? Arr::string($data, 'instanceId') : null,
            actions: isset($data['actions']) ? Arr::array($data, 'actions') : null,
            programs: isset($data['programs']) ? Arr::array($data, 'programs') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind,
            'toolName' => $this->toolName,
            'exactArgs' => $this->exactArgs === null
                ? null
                : array_map(
                    static fn (ExactArgValue|array $value): array => is_array($value)
                        ? ExactArgValue::fromArray($value)->toArray()
                        : $value->toArray(),
                    $this->exactArgs,
                ),
            'targetKind' => $this->targetKind instanceof ProtocolExternalToolBoundTarget ? $this->targetKind->value : $this->targetKind,
            'toolNames' => $this->toolNames,
            'providerId' => $this->providerId,
            'resourceId' => $this->resourceId,
            'instanceId' => $this->instanceId,
            'actions' => $this->actions,
            'programs' => $this->programs,
        ], static fn ($value): bool => $value !== null);
    }
}
