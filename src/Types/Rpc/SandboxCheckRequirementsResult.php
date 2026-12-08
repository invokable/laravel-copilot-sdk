<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class SandboxCheckRequirementsResult implements Arrayable
{
    /** @param SandboxRequirement[] $requirements */
    public function __construct(
        public array $requirements,
        public ?SandboxInstallPlan $install = null,
        public ?string $blockedReason = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            requirements: array_map(
                fn (array $requirement): SandboxRequirement => SandboxRequirement::fromArray($requirement),
                Arr::array($data, 'requirements', []),
            ),
            install: isset($data['install']) ? SandboxInstallPlan::fromArray($data['install']) : null,
            blockedReason: isset($data['blockedReason']) ? Arr::string($data, 'blockedReason') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'requirements' => array_map(fn (SandboxRequirement $requirement): array => $requirement->toArray(), $this->requirements),
            'install' => $this->install?->toArray(),
            'blockedReason' => $this->blockedReason,
        ], fn ($value): bool => $value !== null);
    }
}
