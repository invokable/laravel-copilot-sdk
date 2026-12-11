<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Options for suspending a session.
 *
 * @experimental
 */
readonly class SessionSuspendRequest implements Arrayable
{
    public function __construct(
        public ?bool $preservePendingPermissions = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            preservePendingPermissions: $data['preservePendingPermissions'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'preservePendingPermissions' => $this->preservePendingPermissions,
        ], fn ($value) => $value !== null);
    }
}
