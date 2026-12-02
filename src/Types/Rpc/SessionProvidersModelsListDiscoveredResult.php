<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Selection IDs registered by provider catalog discovery.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SessionProvidersModelsListDiscoveredResult implements Arrayable
{
    /**
     * @param  list<string>  $selectionIds  Selection IDs in registry insertion order.
     */
    public function __construct(
        public array $selectionIds,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            selectionIds: Arr::array($data, 'selectionIds', []),
        );
    }

    public function toArray(): array
    {
        return [
            'selectionIds' => $this->selectionIds,
        ];
    }
}
