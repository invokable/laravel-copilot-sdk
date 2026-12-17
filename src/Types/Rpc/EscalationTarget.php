<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Target model or Fusion plan for an escalation.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class EscalationTarget implements Arrayable
{
    /**
     * @param  array<EscalationTargetStep>|null  $steps
     */
    public function __construct(
        public string $modelId,
        public ?string $pattern = null,
        public ?string $reasoningEffort = null,
        public ?array $steps = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            modelId: Arr::string($data, 'modelId'),
            pattern: $data['pattern'] ?? null,
            reasoningEffort: $data['reasoningEffort'] ?? null,
            steps: isset($data['steps'])
                ? array_map(fn (array $step) => EscalationTargetStep::fromArray($step), Arr::array($data, 'steps'))
                : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'modelId' => $this->modelId,
            'pattern' => $this->pattern,
            'reasoningEffort' => $this->reasoningEffort,
            'steps' => $this->steps !== null
                ? array_map(fn (EscalationTargetStep $step) => $step->toArray(), $this->steps)
                : null,
        ], fn ($value) => $value !== null);
    }
}
