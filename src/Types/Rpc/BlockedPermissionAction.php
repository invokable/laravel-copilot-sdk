<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\PermissionRecoveryReason;

/** @experimental */
readonly class BlockedPermissionAction implements Arrayable
{
    public function __construct(
        public string $episodeId,
        public string $permissionKind,
        public PermissionRecoveryReason|string $recoveryReason,
        public ?string $toolCallId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $reason = Arr::string($data, 'recoveryReason');

        return new self(
            episodeId: Arr::string($data, 'episodeId'),
            permissionKind: Arr::string($data, 'permissionKind'),
            recoveryReason: PermissionRecoveryReason::tryFrom($reason) ?? $reason,
            toolCallId: $data['toolCallId'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'episodeId' => $this->episodeId,
            'permissionKind' => $this->permissionKind,
            'recoveryReason' => $this->recoveryReason instanceof PermissionRecoveryReason ? $this->recoveryReason->value : $this->recoveryReason,
            'toolCallId' => $this->toolCallId,
        ], fn ($value) => $value !== null);
    }
}
