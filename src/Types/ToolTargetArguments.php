<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Tool input parameter names that explicitly identify a bound target.
 *
 * @experimental
 */
readonly class ToolTargetArguments implements Arrayable
{
    public function __construct(
        public ?string $repository = null,
        public ?string $number = null,
    ) {}

    /**
     * @param  array{repository?: string, number?: string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            repository: $data['repository'] ?? null,
            number: $data['number'] ?? null,
        );
    }

    /**
     * @return array{repository?: string, number?: string}
     */
    public function toArray(): array
    {
        return array_filter([
            'repository' => $this->repository,
            'number' => $this->number,
        ], static fn ($value) => $value !== null);
    }
}
