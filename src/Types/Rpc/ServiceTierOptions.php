<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\ServiceTier;

/** @experimental */
readonly class ServiceTierOptions implements Arrayable
{
    public function __construct(
        public ServiceTier|string $tier,
        public int|float|null $timeoutSeconds = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $tier = Arr::string($data, 'tier');

        return new self(
            tier: ServiceTier::tryFrom($tier) ?? $tier,
            timeoutSeconds: $data['timeoutSeconds'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'tier' => $this->tier instanceof ServiceTier ? $this->tier->value : $this->tier,
            'timeoutSeconds' => $this->timeoutSeconds,
        ], fn ($value) => $value !== null);
    }
}
