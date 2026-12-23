<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** GitHub Copilot budget, usage, and reset information for one quota. */
readonly class CopilotQuotaSnapshot implements Arrayable
{
    public function __construct(
        public int|float $entitlementRequests,
        public bool $isUnlimitedEntitlement,
        public int|float $overage,
        public bool $overageAllowedWithExhaustedQuota,
        public int|float $remainingPercentage,
        public bool $usageAllowedWithExhaustedQuota,
        public int|float $usedRequests,
        public ?bool $hasQuota = null,
        public int|float|null $overageEntitlement = null,
        public int|float|null $resetDateEpochMs = null,
        public ?bool $resetDateEstimated = null,
        public ?bool $tokenBasedBilling = null,
        private array $presentFields = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            entitlementRequests: self::number($data['entitlementRequests'] ?? 0),
            isUnlimitedEntitlement: (bool) ($data['isUnlimitedEntitlement'] ?? false),
            overage: self::number($data['overage'] ?? 0),
            overageAllowedWithExhaustedQuota: (bool) ($data['overageAllowedWithExhaustedQuota'] ?? false),
            remainingPercentage: self::number($data['remainingPercentage'] ?? 0),
            usageAllowedWithExhaustedQuota: (bool) ($data['usageAllowedWithExhaustedQuota'] ?? false),
            usedRequests: self::number($data['usedRequests'] ?? 0),
            hasQuota: $data['hasQuota'] ?? null,
            overageEntitlement: array_key_exists('overageEntitlement', $data) && $data['overageEntitlement'] !== null
                ? self::number($data['overageEntitlement'])
                : null,
            resetDateEpochMs: array_key_exists('resetDateEpochMs', $data) && $data['resetDateEpochMs'] !== null
                ? self::number($data['resetDateEpochMs'])
                : null,
            resetDateEstimated: $data['resetDateEstimated'] ?? null,
            tokenBasedBilling: $data['tokenBasedBilling'] ?? null,
            presentFields: array_keys($data),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'entitlementRequests' => $this->entitlementRequests,
            'hasQuota' => $this->hasQuota,
            'isUnlimitedEntitlement' => $this->isUnlimitedEntitlement,
            'overage' => $this->overage,
            'overageAllowedWithExhaustedQuota' => $this->overageAllowedWithExhaustedQuota,
            'overageEntitlement' => $this->overageEntitlement,
            'remainingPercentage' => $this->remainingPercentage,
            'resetDateEpochMs' => $this->resetDateEpochMs,
            'resetDateEstimated' => $this->resetDateEstimated,
            'tokenBasedBilling' => $this->tokenBasedBilling,
            'usageAllowedWithExhaustedQuota' => $this->usageAllowedWithExhaustedQuota,
            'usedRequests' => $this->usedRequests,
        ], fn ($value, $key) => $value !== null || in_array($key, $this->presentFields, true), ARRAY_FILTER_USE_BOTH);
    }

    private static function number(mixed $value): int|float
    {
        return is_numeric($value) ? $value + 0 : 0;
    }
}
