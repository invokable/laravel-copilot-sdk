<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * @experimental
 */
readonly class SessionsReadBinaryAssetResult implements Arrayable
{
    public function __construct(
        public ?SessionsBinaryAsset $asset = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            asset: isset($data['asset']) ? SessionsBinaryAsset::fromArray($data['asset']) : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'asset' => $this->asset?->toArray(),
        ], fn ($value): bool => $value !== null);
    }
}
