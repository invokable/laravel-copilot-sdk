<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\M365QuotaAcquisitionStatus;

/** Provider-specific quota details, retaining fields from unrecognized providers. */
readonly class QuotaDetails implements Arrayable
{
    /**
     * @param  array<string, mixed>  $snapshots
     * @param  array<string, mixed>  $additionalProperties
     */
    public function __construct(
        public string $provider,
        public array $snapshots = [],
        public ?string $acquisitionError = null,
        public M365QuotaAcquisitionStatus|string|null $acquisitionStatus = null,
        public M365QuotaSnapshot|array|null $admission = null,
        public ?int $httpStatus = null,
        public ?string $providerId = null,
        public M365QuotaSnapshot|array|null $snapshot = null,
        private array $presentFields = [],
        private array $additionalProperties = [],
        private ?array $rawUnknownProviderData = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $provider = $data['provider'] ?? '';

        if (! in_array($provider, ['copilot', 'm365'], true)) {
            return new self(
                provider: is_string($provider) ? $provider : '',
                snapshots: is_array($data['snapshots'] ?? null) ? $data['snapshots'] : [],
                acquisitionError: is_string($data['acquisitionError'] ?? null) ? $data['acquisitionError'] : null,
                acquisitionStatus: is_string($data['acquisitionStatus'] ?? null)
                    ? $data['acquisitionStatus']
                    : null,
                admission: is_array($data['admission'] ?? null) ? $data['admission'] : null,
                httpStatus: is_int($data['httpStatus'] ?? null) ? $data['httpStatus'] : null,
                providerId: is_string($data['providerId'] ?? null) ? $data['providerId'] : null,
                snapshot: is_array($data['snapshot'] ?? null) ? $data['snapshot'] : null,
                rawUnknownProviderData: $data,
            );
        }

        $snapshots = $data['snapshots'] ?? [];
        $acquisitionStatus = $data['acquisitionStatus'] ?? null;
        $knownFields = [
            'provider',
            'snapshots',
            'acquisitionError',
            'acquisitionStatus',
            'admission',
            'httpStatus',
            'providerId',
            'snapshot',
        ];

        if ($provider === 'copilot' && is_array($snapshots)) {
            $snapshots = array_map(
                fn ($value): CopilotQuotaSnapshot|array => is_array($value)
                    ? CopilotQuotaSnapshot::fromArray($value)
                    : $value,
                $snapshots,
            );
        }

        return new self(
            provider: $provider,
            snapshots: is_array($snapshots) ? $snapshots : [],
            acquisitionError: $data['acquisitionError'] ?? null,
            acquisitionStatus: $acquisitionStatus === null
                ? null
                : (is_string($acquisitionStatus)
                    ? (M365QuotaAcquisitionStatus::tryFrom($acquisitionStatus) ?? $acquisitionStatus)
                    : $acquisitionStatus),
            admission: $provider === 'm365' && is_array($data['admission'] ?? null)
                ? M365QuotaSnapshot::fromArray($data['admission'])
                : ($data['admission'] ?? null),
            httpStatus: isset($data['httpStatus']) ? (int) $data['httpStatus'] : null,
            providerId: $data['providerId'] ?? null,
            snapshot: $provider === 'm365' && is_array($data['snapshot'] ?? null)
                ? M365QuotaSnapshot::fromArray($data['snapshot'])
                : ($data['snapshot'] ?? null),
            presentFields: array_keys($data),
            additionalProperties: array_diff_key($data, array_flip($knownFields)),
        );
    }

    public function toArray(): array
    {
        if ($this->rawUnknownProviderData !== null) {
            return $this->rawUnknownProviderData;
        }

        $data = [
            'provider' => $this->provider,
            'snapshots' => $this->snapshots !== []
                || in_array('snapshots', $this->presentFields, true)
                || $this->provider === 'copilot'
                ? array_map(
                    fn ($snapshot): mixed => $snapshot instanceof CopilotQuotaSnapshot
                        ? $snapshot->toArray()
                        : $snapshot,
                    $this->snapshots,
                )
                : null,
            'acquisitionError' => $this->acquisitionError,
            'acquisitionStatus' => $this->acquisitionStatus instanceof M365QuotaAcquisitionStatus
                ? $this->acquisitionStatus->value
                : $this->acquisitionStatus,
            'admission' => $this->admission instanceof M365QuotaSnapshot
                ? $this->admission->toArray()
                : $this->admission,
            'httpStatus' => $this->httpStatus,
            'providerId' => $this->providerId,
            'snapshot' => $this->snapshot instanceof M365QuotaSnapshot
                ? $this->snapshot->toArray()
                : $this->snapshot,
        ];

        $data = array_filter(
            $data,
            fn ($value, $key) => $value !== null
                || in_array($key, $this->presentFields, true)
                || ($key === 'snapshots' && $this->provider === 'copilot'),
            ARRAY_FILTER_USE_BOTH,
        );

        return array_merge($this->additionalProperties, $data);
    }
}
