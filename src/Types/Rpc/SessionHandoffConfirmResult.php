<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental
 */
readonly class SessionHandoffConfirmResult implements Arrayable
{
    public function __construct(public bool $confirmed) {}

    public static function fromArray(array $data): self
    {
        return new self(confirmed: Arr::boolean($data, 'confirmed'));
    }

    public function toArray(): array
    {
        return ['confirmed' => $this->confirmed];
    }
}
