<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Result of getting account quota.
 */
readonly class AccountGetQuotaResult implements Arrayable
{
    /**
     * @param  array<string, QuotaSnapshot>  $quotaSnapshots  Monthly Copilot snapshots.
     * @param  array<QuotaMeter|array>  $meters
     */
    public function __construct(
        /** @deprecated Use meters or details instead of monthly Copilot snapshots. */
        public array $quotaSnapshots,
        public array $meters = [],
        public QuotaDetails|array|null $details = null,
        private array $presentFields = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            quotaSnapshots: array_map(
                fn (array $snapshot) => QuotaSnapshot::fromArray($snapshot),
                $data['quotaSnapshots'] ?? [],
            ),
            meters: array_map(
                fn (QuotaMeter|array $meter) => $meter instanceof QuotaMeter ? $meter : QuotaMeter::fromArray($meter),
                $data['meters'] ?? [],
            ),
            details: isset($data['details'])
                ? ($data['details'] instanceof QuotaDetails ? $data['details'] : QuotaDetails::fromArray($data['details']))
                : null,
            presentFields: array_keys($data),
        );
    }

    public function toArray(): array
    {
        $result = [
            'quotaSnapshots' => array_map(
                fn (QuotaSnapshot $snapshot) => $snapshot->toArray(),
                $this->quotaSnapshots,
            ),
            'meters' => array_map(
                fn (QuotaMeter|array $meter) => $meter instanceof QuotaMeter ? $meter->toArray() : $meter,
                $this->meters,
            ),
        ];

        if ($this->details !== null || in_array('details', $this->presentFields, true)) {
            $result['details'] = $this->details instanceof QuotaDetails ? $this->details->toArray() : $this->details;
        }

        return $result;
    }
}
