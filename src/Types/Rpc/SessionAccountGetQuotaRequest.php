<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\QuotaCachePolicy;

readonly class SessionAccountGetQuotaRequest implements Arrayable
{
    public function __construct(public QuotaCachePolicy|string|null $cachePolicy = null) {}

    public static function fromArray(array $data): self
    {
        $cachePolicy = $data['cachePolicy'] ?? null;

        return new self(is_string($cachePolicy) ? (QuotaCachePolicy::tryFrom($cachePolicy) ?? $cachePolicy) : $cachePolicy);
    }

    public function toArray(): array
    {
        return $this->cachePolicy === null ? [] : [
            'cachePolicy' => $this->cachePolicy instanceof QuotaCachePolicy ? $this->cachePolicy->value : $this->cachePolicy,
        ];
    }
}
