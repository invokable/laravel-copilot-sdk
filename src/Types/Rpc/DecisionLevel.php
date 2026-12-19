<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * One level of a score question.
 *
 * @experimental
 */
readonly class DecisionLevel implements Arrayable
{
    public function __construct(
        public string $label,
        public ?string $description = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(label: $data['label'], description: $data['description'] ?? null);
    }

    public function toArray(): array
    {
        return array_filter([
            'label' => $this->label,
            'description' => $this->description,
        ], fn ($value) => $value !== null);
    }
}
