<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class BuiltinToolInputSchema implements Arrayable
{
    /** @param  array<string, mixed>  $additionalProperties */
    public function __construct(
        public string $type,
        public array $additionalProperties = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $type = Arr::string($data, 'type');
        unset($data['type']);

        return new self($type, $data);
    }

    public function toArray(): array
    {
        return ['type' => $this->type, ...$this->additionalProperties, 'type' => $this->type];
    }
}
