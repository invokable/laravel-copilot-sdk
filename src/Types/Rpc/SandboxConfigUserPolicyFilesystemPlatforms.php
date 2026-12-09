<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Platform-specific filesystem rules.
 *
 * @experimental
 */
readonly class SandboxConfigUserPolicyFilesystemPlatforms implements Arrayable
{
    public function __construct(
        public SandboxConfigUserPolicyFilesystemPlatform|array|null $windows = null,
        public SandboxConfigUserPolicyFilesystemPlatform|array|null $linux = null,
        public SandboxConfigUserPolicyFilesystemPlatform|array|null $macos = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $windows = $data['windows'] ?? null;
        $linux = $data['linux'] ?? null;
        $macos = $data['macos'] ?? null;

        return new self(
            windows: $windows !== null && ! $windows instanceof SandboxConfigUserPolicyFilesystemPlatform
                ? SandboxConfigUserPolicyFilesystemPlatform::fromArray($windows)
                : $windows,
            linux: $linux !== null && ! $linux instanceof SandboxConfigUserPolicyFilesystemPlatform
                ? SandboxConfigUserPolicyFilesystemPlatform::fromArray($linux)
                : $linux,
            macos: $macos !== null && ! $macos instanceof SandboxConfigUserPolicyFilesystemPlatform
                ? SandboxConfigUserPolicyFilesystemPlatform::fromArray($macos)
                : $macos,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'windows' => $this->windows instanceof SandboxConfigUserPolicyFilesystemPlatform
                ? $this->windows->toArray()
                : $this->windows,
            'linux' => $this->linux instanceof SandboxConfigUserPolicyFilesystemPlatform
                ? $this->linux->toArray()
                : $this->linux,
            'macos' => $this->macos instanceof SandboxConfigUserPolicyFilesystemPlatform
                ? $this->macos->toArray()
                : $this->macos,
        ], fn ($value) => $value !== null);
    }
}
