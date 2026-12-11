<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

readonly class AccountAuthenticateFlow implements Arrayable
{
    public function __construct(public string $flowId) {}

    public static function fromArray(array $data): self
    {
        return new self($data['flowId'] ?? '');
    }

    public function toArray(): array
    {
        return ['flowId' => $this->flowId];
    }
}
