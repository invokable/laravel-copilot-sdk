<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

readonly class AccountAuthenticateAdvanceRequest implements Arrayable
{
    public function __construct(public string $flowId, public ?bool $allowPlaintext = null) {}

    public static function fromArray(array $data): self
    {
        return new self($data['flowId'] ?? '', $data['allowPlaintext'] ?? null);
    }

    public function toArray(): array
    {
        return array_filter(['flowId' => $this->flowId, 'allowPlaintext' => $this->allowPlaintext], static fn ($value): bool => $value !== null);
    }
}
