<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** @experimental */
readonly class AssistedApprovalAssessmentUnavailable implements Arrayable
{
    public string $status;

    public function __construct()
    {
        $this->status = 'unavailable';
    }

    public static function fromArray(array $data): static
    {
        return new static;
    }

    public function toArray(): array
    {
        return ['status' => $this->status];
    }
}
