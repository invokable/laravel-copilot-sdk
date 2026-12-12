<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * An identity or resource-token acquisition request.
 *
 * @experimental
 */
readonly class EntraTokenAcquireRequest implements Arrayable
{
    /**
     * @param  list<string>|null  $scopes
     */
    public function __construct(
        public string $kind,
        public string $clientId,
        public string $reason,
        public ?string $accountId = null,
        public ?array $scopes = null,
        public ?string $audience = null,
        public ?string $tenant = null,
        public ?bool $skipCachedAccessToken = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            kind: Arr::string($data, 'kind'),
            clientId: Arr::string($data, 'clientId'),
            reason: Arr::string($data, 'reason'),
            accountId: $data['accountId'] ?? null,
            scopes: $data['scopes'] ?? null,
            audience: $data['audience'] ?? null,
            tenant: $data['tenant'] ?? null,
            skipCachedAccessToken: $data['skipCachedAccessToken'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind,
            'clientId' => $this->clientId,
            'reason' => $this->reason,
            'accountId' => $this->accountId,
            'scopes' => $this->scopes,
            'audience' => $this->audience,
            'tenant' => $this->tenant,
            'skipCachedAccessToken' => $this->skipCachedAccessToken,
        ], fn ($value) => $value !== null);
    }
}
