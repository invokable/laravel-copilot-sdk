<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\AccountKind;

readonly class Account implements Arrayable
{
    public function __construct(
        public string $host,
        public string $login,
        public AccountKind|string $kind,
        public bool $supportsInference,
        public string $accountId,
        public ?string $derivedFrom = null,
        public ?string $authSource = null,
        public ?string $label = null,
        public ?string $health = null,
        public ?string $statusMessage = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            host: $data['host'] ?? '',
            login: $data['login'] ?? '',
            kind: AccountKind::tryFrom($data['kind'] ?? '') ?? ($data['kind'] ?? ''),
            supportsInference: (bool) ($data['supportsInference'] ?? false),
            accountId: $data['accountId'] ?? '',
            derivedFrom: $data['derivedFrom'] ?? null,
            authSource: $data['authSource'] ?? null,
            label: $data['label'] ?? null,
            health: $data['health'] ?? null,
            statusMessage: $data['statusMessage'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'host' => $this->host,
            'login' => $this->login,
            'kind' => $this->kind instanceof AccountKind ? $this->kind->value : $this->kind,
            'derivedFrom' => $this->derivedFrom,
            'supportsInference' => $this->supportsInference,
            'authSource' => $this->authSource,
            'accountId' => $this->accountId,
            'label' => $this->label,
            'health' => $this->health,
            'statusMessage' => $this->statusMessage,
        ], fn ($value) => $value !== null);
    }
}
