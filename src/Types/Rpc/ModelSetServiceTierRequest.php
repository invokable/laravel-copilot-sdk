<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class ModelSetServiceTierRequest implements Arrayable
{
    public function __construct(public ServiceTierOptions $serviceTier) {}

    public static function fromArray(array $data): self
    {
        return new self(serviceTier: ServiceTierOptions::fromArray(Arr::array($data, 'serviceTier')));
    }

    public function toArray(): array
    {
        return ['serviceTier' => $this->serviceTier->toArray()];
    }
}
