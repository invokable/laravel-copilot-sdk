<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Filesystem rules for a specific execution platform.
 *
 * @experimental
 */
readonly class SandboxConfigUserPolicyFilesystemPlatform implements Arrayable
{
    public function __construct(
        public ?array $readwritePaths = null,
        public ?array $readonlyPaths = null,
        public ?array $deniedPaths = null,
        public ?array $enumeratePaths = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            readwritePaths: $data['readwritePaths'] ?? null,
            readonlyPaths: $data['readonlyPaths'] ?? null,
            deniedPaths: $data['deniedPaths'] ?? null,
            enumeratePaths: $data['enumeratePaths'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'readwritePaths' => $this->readwritePaths,
            'readonlyPaths' => $this->readonlyPaths,
            'deniedPaths' => $this->deniedPaths,
            'enumeratePaths' => $this->enumeratePaths,
        ], fn ($value) => $value !== null);
    }
}
