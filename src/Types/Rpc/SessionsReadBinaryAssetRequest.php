<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental
 */
readonly class SessionsReadBinaryAssetRequest implements Arrayable
{
    public function __construct(
        public string $sessionId,
        public string $assetId,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            sessionId: Arr::string($data, 'sessionId'),
            assetId: Arr::string($data, 'assetId'),
        );
    }

    public function toArray(): array
    {
        return ['sessionId' => $this->sessionId, 'assetId' => $this->assetId];
    }
}
