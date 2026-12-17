<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\IndexRequestOutcome;

/** @experimental */
readonly class SessionIndexRequestResult implements Arrayable
{
    public function __construct(
        public IndexRequestOutcome|string $outcome,
        public ?string $repository = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $outcome = Arr::string($data, 'outcome');

        return new self(
            outcome: IndexRequestOutcome::tryFrom($outcome) ?? $outcome,
            repository: isset($data['repository']) ? Arr::string($data, 'repository') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'outcome' => $this->outcome instanceof IndexRequestOutcome ? $this->outcome->value : $this->outcome,
            'repository' => $this->repository,
        ], fn ($value) => $value !== null);
    }
}
