<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Credential-free direct listener identity.
 *
 * @experimental
 */
readonly class HostPublicIdentity implements Arrayable
{
    /** @param array<HostSealingKey> $encryptionKeys */
    public function __construct(
        public string $computeId,
        public string $generation,
        public string $address,
        public array $encryptionKeys,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            computeId: $data['computeId'],
            generation: $data['generation'],
            address: $data['address'],
            encryptionKeys: array_map(
                static fn (HostSealingKey|array $key) => $key instanceof HostSealingKey
                    ? $key
                    : HostSealingKey::fromArray($key),
                $data['encryptionKeys'],
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'computeId' => $this->computeId,
            'generation' => $this->generation,
            'address' => $this->address,
            'encryptionKeys' => array_map(
                static fn (HostSealingKey $key) => $key->toArray(),
                $this->encryptionKeys,
            ),
        ];
    }
}
