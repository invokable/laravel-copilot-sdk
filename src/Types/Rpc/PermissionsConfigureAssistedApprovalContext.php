<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class PermissionsConfigureAssistedApprovalContext implements Arrayable
{
    public function __construct(
        public string $source,
        public mixed $value,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(source: Arr::string($data, 'source'), value: $data['value']);
    }

    public function toArray(): array
    {
        return ['source' => $this->source, 'value' => $this->value];
    }
}
