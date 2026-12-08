<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

readonly class AccountsSetActiveRequest implements Arrayable
{
    public function __construct(public string $accountId) {}

    public static function fromArray(array $data): self
    {
        return new self(accountId: $data['accountId'] ?? '');
    }

    public function toArray(): array
    {
        return ['accountId' => $this->accountId];
    }
}
