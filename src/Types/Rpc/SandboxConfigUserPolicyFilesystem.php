<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Filesystem rules merged into the base sandbox policy.
 *
 * @experimental
 */
readonly class SandboxConfigUserPolicyFilesystem implements Arrayable
{
    public function __construct(
        public ?array $readwritePaths = null,
        public ?array $readonlyPaths = null,
        public ?array $deniedPaths = null,
        public ?bool $clearPolicyOnExit = null,
        public ?array $enumeratePaths = null,
        public SandboxConfigUserPolicyFilesystemPlatforms|array|null $platforms = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $platforms = $data['platforms'] ?? null;

        return new self(
            readwritePaths: $data['readwritePaths'] ?? null,
            readonlyPaths: $data['readonlyPaths'] ?? null,
            deniedPaths: $data['deniedPaths'] ?? null,
            clearPolicyOnExit: $data['clearPolicyOnExit'] ?? null,
            enumeratePaths: $data['enumeratePaths'] ?? null,
            platforms: $platforms !== null && ! $platforms instanceof SandboxConfigUserPolicyFilesystemPlatforms
                ? SandboxConfigUserPolicyFilesystemPlatforms::fromArray($platforms)
                : $platforms,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'readwritePaths' => $this->readwritePaths,
            'readonlyPaths' => $this->readonlyPaths,
            'deniedPaths' => $this->deniedPaths,
            'clearPolicyOnExit' => $this->clearPolicyOnExit,
            'enumeratePaths' => $this->enumeratePaths,
            'platforms' => $this->platforms instanceof SandboxConfigUserPolicyFilesystemPlatforms
                ? $this->platforms->toArray()
                : $this->platforms,
        ], fn ($value) => $value !== null);
    }
}
