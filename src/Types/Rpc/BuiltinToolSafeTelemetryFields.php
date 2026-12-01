<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** @experimental */
readonly class BuiltinToolSafeTelemetryFields implements Arrayable
{
    public function __construct(
        public ?bool $name = null,
        public ?bool $inputsNames = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self($data['name'] ?? null, $data['inputsNames'] ?? null);
    }

    public function toArray(): array
    {
        return array_filter(get_object_vars($this), fn ($value) => $value !== null);
    }
}
