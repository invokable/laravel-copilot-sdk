<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * A model's role in an escalation Fusion plan.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class EscalationTargetStep implements Arrayable
{
    public function __construct(
        public string $modelId,
        public string $role,
        public ?string $reasoningEffort = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            modelId: Arr::string($data, 'modelId'),
            role: Arr::string($data, 'role'),
            reasoningEffort: $data['reasoningEffort'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'modelId' => $this->modelId,
            'role' => $this->role,
            'reasoningEffort' => $this->reasoningEffort,
        ], fn ($value) => $value !== null);
    }
}
