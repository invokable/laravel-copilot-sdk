<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class AssistedApprovalAssessmentCompleted implements Arrayable
{
    public string $status;

    /**
     * @param  'approve'|'requireApproval'  $recommendation
     */
    public function __construct(
        public string $recommendation,
        public ?string $rationale = null,
    ) {
        $this->status = 'completed';
    }

    public static function fromArray(array $data): static
    {
        return new static(
            recommendation: Arr::string($data, 'recommendation'),
            rationale: isset($data['rationale']) ? Arr::string($data, 'rationale') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'status' => $this->status,
            'recommendation' => $this->recommendation,
            'rationale' => $this->rationale,
        ], fn ($value) => $value !== null);
    }
}
