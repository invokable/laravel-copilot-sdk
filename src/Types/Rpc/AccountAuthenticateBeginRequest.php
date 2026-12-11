<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\AccountKind;
use Revolution\Copilot\Enums\AuthenticateInteraction;
use Revolution\Copilot\Enums\AuthenticateMethod;

readonly class AccountAuthenticateBeginRequest implements Arrayable
{
    public function __construct(
        public AccountKind|string $kind,
        public ?string $host = null,
        public AuthenticateMethod|string|null $method = null,
        public ?string $accountId = null,
        public ?string $baseAccountId = null,
        public AuthenticateInteraction|string|null $interaction = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            kind: AccountKind::tryFrom($data['kind'] ?? '') ?? ($data['kind'] ?? ''),
            host: $data['host'] ?? null,
            method: isset($data['method']) ? (AuthenticateMethod::tryFrom($data['method']) ?? $data['method']) : null,
            accountId: $data['accountId'] ?? null,
            baseAccountId: $data['baseAccountId'] ?? null,
            interaction: isset($data['interaction']) ? (AuthenticateInteraction::tryFrom($data['interaction']) ?? $data['interaction']) : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind instanceof AccountKind ? $this->kind->value : $this->kind,
            'host' => $this->host,
            'method' => $this->method instanceof AuthenticateMethod ? $this->method->value : $this->method,
            'accountId' => $this->accountId,
            'baseAccountId' => $this->baseAccountId,
            'interaction' => $this->interaction instanceof AuthenticateInteraction ? $this->interaction->value : $this->interaction,
        ], static fn ($value): bool => $value !== null);
    }
}
