<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Result of adding a path to session permission allow-list.
 */
readonly class PermissionsPathsAddResult implements Arrayable
{
    public function __construct(
        public bool $success,
        public ?string $directoryGranted = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            success: Arr::boolean($data, 'success'),
            directoryGranted: $data['directoryGranted'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'success' => $this->success,
            'directoryGranted' => $this->directoryGranted,
        ], fn ($value) => $value !== null);
    }
}
