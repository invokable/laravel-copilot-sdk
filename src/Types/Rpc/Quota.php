<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** Current account quota and its known provider allowances. */
readonly class Quota implements Arrayable
{
    /**
     * @param  array<QuotaMeter|array>  $meters
     */
    public function __construct(
        public array $meters = [],
        public QuotaDetails|array|null $details = null,
        private array $presentFields = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $details = $data['details'] ?? null;

        return new self(
            meters: array_map(
                fn (QuotaMeter|array $meter): QuotaMeter => $meter instanceof QuotaMeter
                    ? $meter
                    : QuotaMeter::fromArray($meter),
                $data['meters'] ?? [],
            ),
            details: $details instanceof QuotaDetails
                ? $details
                : (is_array($details) ? QuotaDetails::fromArray($details) : null),
            presentFields: array_keys($data),
        );
    }

    public function toArray(): array
    {
        $data = [
            'details' => $this->details instanceof QuotaDetails
                ? $this->details->toArray()
                : $this->details,
            'meters' => array_map(
                fn (QuotaMeter|array $meter): array => $meter instanceof QuotaMeter
                    ? $meter->toArray()
                    : $meter,
                $this->meters,
            ),
        ];

        return array_filter(
            $data,
            fn ($value, $key) => $value !== null || in_array($key, $this->presentFields, true),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}
