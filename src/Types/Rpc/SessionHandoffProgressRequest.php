<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental
 */
readonly class SessionHandoffProgressRequest implements Arrayable
{
    public function __construct(
        public string $callbackId,
        public SessionsOpenProgress $update,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            callbackId: Arr::string($data, 'callbackId'),
            update: SessionsOpenProgress::fromArray(Arr::array($data, 'update')),
        );
    }

    public function toArray(): array
    {
        return ['callbackId' => $this->callbackId, 'update' => $this->update->toArray()];
    }
}
