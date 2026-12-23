<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** One provider-reported allowance. */
readonly class QuotaMeter implements Arrayable
{
    public function __construct(
        public string $id,
        public int|float|null $percentRemaining,
        public bool $unlimited,
        public ?string $resetsAt = null,
        public ?string $windowDisplayName = null,
        public ?string $windowDuration = null,
        private array $presentFields = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? '',
            percentRemaining: array_key_exists('percentRemaining', $data) && $data['percentRemaining'] !== null
                ? self::number($data['percentRemaining'])
                : null,
            unlimited: (bool) ($data['unlimited'] ?? false),
            resetsAt: $data['resetsAt'] ?? null,
            windowDisplayName: $data['windowDisplayName'] ?? null,
            windowDuration: $data['windowDuration'] ?? null,
            presentFields: array_keys($data),
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'percentRemaining' => $this->percentRemaining,
            'resetsAt' => $this->resetsAt,
            'unlimited' => $this->unlimited,
            'windowDisplayName' => $this->windowDisplayName,
            'windowDuration' => $this->windowDuration,
        ], fn ($value, $key) => $value !== null
            || $key === 'percentRemaining'
            || in_array($key, $this->presentFields, true), ARRAY_FILTER_USE_BOTH);
    }

    private static function number(mixed $value): int|float
    {
        return is_numeric($value) ? $value + 0 : 0;
    }
}
