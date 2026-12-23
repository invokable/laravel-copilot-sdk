<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** Microsoft 365 Copilot quota and monthly AI credit usage. */
readonly class M365QuotaSnapshot implements Arrayable
{
    public function __construct(
        public ?string $accessState = null,
        public int|float|null $availableQuantity = null,
        public ?string $capacityState = null,
        public int|float|null $consumedQuantity = null,
        public int|float|null $entitledQuantity = null,
        public ?bool $hasQuota = null,
        public ?string $reason = null,
        public ?string $service = null,
        public ?string $source = null,
        public ?string $usageCycleStart = null,
        public ?string $usageQueriedAt = null,
        public ?string $usageResetOn = null,
        public ?string $usageScope = null,
        public ?string $usageState = null,
        public ?string $usageUnit = null,
        private array $presentFields = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            accessState: $data['accessState'] ?? null,
            availableQuantity: self::nullableNumber($data, 'availableQuantity'),
            capacityState: $data['capacityState'] ?? null,
            consumedQuantity: self::nullableNumber($data, 'consumedQuantity'),
            entitledQuantity: self::nullableNumber($data, 'entitledQuantity'),
            hasQuota: $data['hasQuota'] ?? null,
            reason: $data['reason'] ?? null,
            service: $data['service'] ?? null,
            source: $data['source'] ?? null,
            usageCycleStart: $data['usageCycleStart'] ?? null,
            usageQueriedAt: $data['usageQueriedAt'] ?? null,
            usageResetOn: $data['usageResetOn'] ?? null,
            usageScope: $data['usageScope'] ?? null,
            usageState: $data['usageState'] ?? null,
            usageUnit: $data['usageUnit'] ?? null,
            presentFields: array_keys($data),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'accessState' => $this->accessState,
            'availableQuantity' => $this->availableQuantity,
            'capacityState' => $this->capacityState,
            'consumedQuantity' => $this->consumedQuantity,
            'entitledQuantity' => $this->entitledQuantity,
            'hasQuota' => $this->hasQuota,
            'reason' => $this->reason,
            'service' => $this->service,
            'source' => $this->source,
            'usageCycleStart' => $this->usageCycleStart,
            'usageQueriedAt' => $this->usageQueriedAt,
            'usageResetOn' => $this->usageResetOn,
            'usageScope' => $this->usageScope,
            'usageState' => $this->usageState,
            'usageUnit' => $this->usageUnit,
        ], fn ($value, $key) => $value !== null || in_array($key, $this->presentFields, true), ARRAY_FILTER_USE_BOTH);
    }

    private static function nullableNumber(array $data, string $key): int|float|null
    {
        return array_key_exists($key, $data) && $data[$key] !== null
            ? self::number($data[$key])
            : null;
    }

    private static function number(mixed $value): int|float
    {
        return is_numeric($value) ? $value + 0 : 0;
    }
}
