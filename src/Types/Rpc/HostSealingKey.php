<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Public recipient key for host sealing.
 *
 * @experimental
 */
readonly class HostSealingKey implements Arrayable
{
    public function __construct(
        public string $keyId,
        public string $use,
        public string $algorithm,
        public string $publicKey,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            keyId: $data['keyId'],
            use: $data['use'],
            algorithm: $data['algorithm'],
            publicKey: $data['publicKey'],
        );
    }

    public function toArray(): array
    {
        return [
            'keyId' => $this->keyId,
            'use' => $this->use,
            'algorithm' => $this->algorithm,
            'publicKey' => $this->publicKey,
        ];
    }
}
