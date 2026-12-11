<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\AccountAuthenticateFailure;
use Revolution\Copilot\Enums\AccountAuthenticateStepKind;

readonly class AccountAuthenticateStep implements Arrayable
{
    public function __construct(
        public AccountAuthenticateStepKind|string $kind,
        public ?string $url = null,
        public ?string $userCode = null,
        public ?string $verificationUri = null,
        public int|float|null $expiresIn = null,
        public int|float|null $interval = null,
        public ?Account $account = null,
        public AccountAuthenticateFailure|string|null $reason = null,
        public ?string $message = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            kind: AccountAuthenticateStepKind::tryFrom($data['kind'] ?? '') ?? ($data['kind'] ?? ''),
            url: $data['url'] ?? null,
            userCode: $data['userCode'] ?? null,
            verificationUri: $data['verificationUri'] ?? null,
            expiresIn: $data['expiresIn'] ?? null,
            interval: $data['interval'] ?? null,
            account: isset($data['account']) ? Account::fromArray($data['account']) : null,
            reason: isset($data['reason']) ? (AccountAuthenticateFailure::tryFrom($data['reason']) ?? $data['reason']) : null,
            message: $data['message'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind instanceof AccountAuthenticateStepKind ? $this->kind->value : $this->kind,
            'url' => $this->url,
            'userCode' => $this->userCode,
            'verificationUri' => $this->verificationUri,
            'expiresIn' => $this->expiresIn,
            'interval' => $this->interval,
            'account' => $this->account?->toArray(),
            'reason' => $this->reason instanceof AccountAuthenticateFailure ? $this->reason->value : $this->reason,
            'message' => $this->message,
        ], static fn ($value): bool => $value !== null);
    }
}
