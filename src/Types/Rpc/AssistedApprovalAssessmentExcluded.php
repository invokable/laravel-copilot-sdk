<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class AssistedApprovalAssessmentExcluded implements Arrayable
{
    public string $status;

    public function __construct(public string $reason)
    {
        $this->status = 'excluded';
    }

    public static function fromArray(array $data): static
    {
        return new static(reason: Arr::string($data, 'reason'));
    }

    public function toArray(): array
    {
        return ['status' => $this->status, 'reason' => $this->reason];
    }
}
