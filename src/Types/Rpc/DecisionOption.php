<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * One candidate answer to a choice question.
 *
 * @experimental
 */
readonly class DecisionOption implements Arrayable
{
    public function __construct(
        public string $value,
        public ?string $description = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            value: $data['value'],
            description: $data['description'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'value' => $this->value,
            'description' => $this->description,
        ], fn ($value) => $value !== null);
    }
}
