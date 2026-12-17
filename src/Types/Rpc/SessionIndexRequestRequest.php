<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\IndexKind;

/** @experimental */
readonly class SessionIndexRequestRequest implements Arrayable
{
    public function __construct(
        public IndexKind|string $index,
    ) {}

    public static function fromArray(array $data): self
    {
        $index = Arr::string($data, 'index');

        return new self(index: IndexKind::tryFrom($index) ?? $index);
    }

    public function toArray(): array
    {
        return ['index' => $this->index instanceof IndexKind ? $this->index->value : $this->index];
    }
}
