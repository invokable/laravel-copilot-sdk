<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Parameters for retrieving a remote session's frontend URL.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class RemoteGetFrontendUrlRequest implements Arrayable
{
    /**
     * @param  ?int  $attachId  Only available to trusted in-process CLI hosts.
     */
    public function __construct(
        public ?int $attachId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            attachId: $data['attachId'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'attachId' => $this->attachId,
        ], fn ($value): bool => $value !== null);
    }
}
