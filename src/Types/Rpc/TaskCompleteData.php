<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\TaskCompletionOutcome;

/**
 * Java: SessionToolsTaskCompleteEventDataResult.
 *
 * @experimental
 */
readonly class TaskCompleteData implements Arrayable
{
    /** @param  array<int, BlockedPermissionAction>|null  $blockedActions */
    public function __construct(
        public ?array $blockedActions = null,
        public ?TaskBlocker $blocker = null,
        public ?int $objectiveId = null,
        public TaskCompletionOutcome|string|null $outcome = null,
        public ?string $reason = null,
        public ?bool $success = null,
        public ?string $summary = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $outcome = $data['outcome'] ?? null;

        return new self(
            blockedActions: isset($data['blockedActions']) ? array_map(fn (array $action) => BlockedPermissionAction::fromArray($action), $data['blockedActions']) : null,
            blocker: isset($data['blocker']) ? TaskBlocker::fromArray($data['blocker']) : null,
            objectiveId: $data['objectiveId'] ?? null,
            outcome: $outcome !== null ? TaskCompletionOutcome::tryFrom($outcome) ?? $outcome : null,
            reason: $data['reason'] ?? null,
            success: $data['success'] ?? null,
            summary: $data['summary'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'blockedActions' => $this->blockedActions === null ? null : array_map(fn (BlockedPermissionAction $action) => $action->toArray(), $this->blockedActions),
            'blocker' => $this->blocker?->toArray(),
            'objectiveId' => $this->objectiveId,
            'outcome' => $this->outcome instanceof TaskCompletionOutcome ? $this->outcome->value : $this->outcome,
            'reason' => $this->reason,
            'success' => $this->success,
            'summary' => $this->summary,
        ], fn ($value) => $value !== null);
    }
}
