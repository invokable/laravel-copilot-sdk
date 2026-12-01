<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\PermissionRecoveryReason;

/** @experimental */
readonly class PermissionRecoveryData implements Arrayable
{
    /**
     * @param  array<int, array<string, mixed>>  $attempts
     * @param  array<string, mixed>|null  $runState
     */
    public function __construct(
        public array $attempts,
        public string $episodeId,
        public int $maxAttempts,
        public string $onBlocked,
        public PermissionRecoveryReason|string $reason,
        public string $status,
        public ?string $ownerAgentId = null,
        public ?string $ownerSessionId = null,
        public ?array $runState = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $reason = Arr::string($data, 'reason');

        return new self(
            attempts: Arr::array($data, 'attempts'),
            episodeId: Arr::string($data, 'episodeId'),
            maxAttempts: Arr::integer($data, 'maxAttempts'),
            onBlocked: Arr::string($data, 'onBlocked'),
            reason: PermissionRecoveryReason::tryFrom($reason) ?? $reason,
            status: Arr::string($data, 'status'),
            ownerAgentId: $data['ownerAgentId'] ?? null,
            ownerSessionId: $data['ownerSessionId'] ?? null,
            runState: $data['runState'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'attempts' => $this->attempts,
            'episodeId' => $this->episodeId,
            'maxAttempts' => $this->maxAttempts,
            'onBlocked' => $this->onBlocked,
            'reason' => $this->reason instanceof PermissionRecoveryReason ? $this->reason->value : $this->reason,
            'status' => $this->status,
            'ownerAgentId' => $this->ownerAgentId,
            'ownerSessionId' => $this->ownerSessionId,
            'runState' => $this->runState === [] ? (object) [] : $this->runState,
        ], fn ($value) => $value !== null);
    }
}
