<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class BuiltinToolFormat implements Arrayable
{
    public function __construct(
        public string $type,
        public string $syntax,
        public string $definition,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(Arr::string($data, 'type'), Arr::string($data, 'syntax'), Arr::string($data, 'definition'));
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
