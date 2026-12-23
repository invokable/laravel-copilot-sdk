<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\QuotaCachePolicy;

/**
 * Request for account quota with optional per-user token.
 */
readonly class AccountGetQuotaRequest implements Arrayable
{
    /**
     * @param  ?string  $gitHubToken  GitHub token for per-user quota lookup. When provided, resolves this token to determine
     *                                the user's quota instead of using the global auth.
     * @param  ?string  $accountId  Saved account ID; do not combine with gitHubToken.
     */
    public function __construct(
        public ?string $gitHubToken = null,
        public ?string $accountId = null,
        public QuotaCachePolicy|string|null $cachePolicy = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            gitHubToken: $data['gitHubToken'] ?? null,
            accountId: $data['accountId'] ?? null,
            cachePolicy: isset($data['cachePolicy']) && is_string($data['cachePolicy'])
                ? (QuotaCachePolicy::tryFrom($data['cachePolicy']) ?? $data['cachePolicy'])
                : ($data['cachePolicy'] ?? null),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'gitHubToken' => $this->gitHubToken,
            'accountId' => $this->accountId,
            'cachePolicy' => $this->cachePolicy instanceof QuotaCachePolicy ? $this->cachePolicy->value : $this->cachePolicy,
        ], fn ($v) => $v !== null);
    }
}
