<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental
 */
readonly class SessionHandoffConfirmRequest implements Arrayable
{
    public function __construct(
        public string $callbackId,
        public string $localRepo,
        public string $remoteRepo,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            callbackId: Arr::string($data, 'callbackId'),
            localRepo: Arr::string($data, 'localRepo'),
            remoteRepo: Arr::string($data, 'remoteRepo'),
        );
    }

    public function toArray(): array
    {
        return ['callbackId' => $this->callbackId, 'localRepo' => $this->localRepo, 'remoteRepo' => $this->remoteRepo];
    }
}
