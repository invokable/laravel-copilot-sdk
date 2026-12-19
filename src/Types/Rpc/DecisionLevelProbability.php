<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Probability assigned to one score level.
 *
 * @experimental
 */
readonly class DecisionLevelProbability implements Arrayable
{
    public function __construct(
        public string $label,
        public float $probability,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(label: $data['label'], probability: $data['probability']);
    }

    public function toArray(): array
    {
        return ['label' => $this->label, 'probability' => $this->probability];
    }
}
