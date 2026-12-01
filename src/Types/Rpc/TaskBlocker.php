<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\TaskBlockerKind;
use Revolution\Copilot\Enums\TaskBlockerReason;

/** @experimental */
readonly class TaskBlocker implements Arrayable
{
    public function __construct(
        public TaskBlockerKind|string $kind,
        public PermissionRecoveryData $permissionRecovery,
        public TaskBlockerReason|string $reason,
        public bool $resumable,
    ) {}

    public static function fromArray(array $data): self
    {
        $kind = Arr::string($data, 'kind');
        $reason = Arr::string($data, 'reason');

        return new self(
            kind: TaskBlockerKind::tryFrom($kind) ?? $kind,
            permissionRecovery: PermissionRecoveryData::fromArray(Arr::array($data, 'permissionRecovery')),
            reason: TaskBlockerReason::tryFrom($reason) ?? $reason,
            resumable: Arr::boolean($data, 'resumable'),
        );
    }

    public function toArray(): array
    {
        return [
            'kind' => $this->kind instanceof TaskBlockerKind ? $this->kind->value : $this->kind,
            'permissionRecovery' => $this->permissionRecovery->toArray(),
            'reason' => $this->reason instanceof TaskBlockerReason ? $this->reason->value : $this->reason,
            'resumable' => $this->resumable,
        ];
    }
}
