<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Mission Control frontend URL for a remote session.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class RemoteGetFrontendUrlResult implements Arrayable
{
    public function __construct(
        public ?string $frontendUrl,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            frontendUrl: $data['frontendUrl'] ?? null,
        );
    }

    public function toArray(): array
    {
        return ['frontendUrl' => $this->frontendUrl];
    }
}
