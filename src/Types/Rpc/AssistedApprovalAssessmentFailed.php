<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class AssistedApprovalAssessmentFailed implements Arrayable
{
    public string $status;

    public function __construct(
        public string $reason,
        public ?string $message = null,
    ) {
        $this->status = 'failed';
    }

    public static function fromArray(array $data): static
    {
        return new static(
            reason: Arr::string($data, 'reason'),
            message: isset($data['message']) ? Arr::string($data, 'message') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'status' => $this->status,
            'reason' => $this->reason,
            'message' => $this->message,
        ], fn ($value) => $value !== null);
    }
}
