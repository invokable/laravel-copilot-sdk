<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\SessionsBinaryAssetType;

/**
 * @experimental
 */
readonly class SessionsBinaryAsset implements Arrayable
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function __construct(
        public string $assetId,
        public SessionsBinaryAssetType|string $type,
        public string $mimeType,
        public int $byteLength,
        public string $data,
        public ?string $description = null,
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $type = Arr::string($data, 'type');

        return new self(
            assetId: Arr::string($data, 'assetId'),
            type: SessionsBinaryAssetType::tryFrom($type) ?? $type,
            mimeType: Arr::string($data, 'mimeType'),
            byteLength: Arr::integer($data, 'byteLength'),
            data: Arr::string($data, 'data'),
            description: $data['description'] ?? null,
            metadata: $data['metadata'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'assetId' => $this->assetId,
            'type' => $this->type instanceof SessionsBinaryAssetType ? $this->type->value : $this->type,
            'mimeType' => $this->mimeType,
            'byteLength' => $this->byteLength,
            'data' => $this->data,
            'description' => $this->description,
            'metadata' => $this->metadata,
        ], fn ($value): bool => $value !== null);
    }
}
