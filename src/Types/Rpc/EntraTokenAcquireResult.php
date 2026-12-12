<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * A host-owned Entra identity, token, or terminal outcome.
 *
 * @experimental
 */
readonly class EntraTokenAcquireResult implements Arrayable
{
    public function __construct(
        public string $kind,
        public ?string $accountId = null,
        public ?string $username = null,
        public ?string $tenantId = null,
        public ?string $accessToken = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            kind: Arr::string($data, 'kind'),
            accountId: $data['accountId'] ?? null,
            username: $data['username'] ?? null,
            tenantId: $data['tenantId'] ?? null,
            accessToken: $data['accessToken'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind,
            'accountId' => $this->accountId,
            'username' => $this->username,
            'tenantId' => $this->tenantId,
            'accessToken' => $this->accessToken,
        ], fn ($value) => $value !== null);
    }
}
