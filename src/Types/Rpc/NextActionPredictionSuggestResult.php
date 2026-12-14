<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** @experimental */
readonly class NextActionPredictionSuggestResult implements Arrayable
{
    public function __construct(
        public ?string $suggestionId = null,
        public ?string $reason = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            suggestionId: $data['suggestionId'] ?? null,
            reason: $data['reason'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'suggestionId' => $this->suggestionId,
            'reason' => $this->reason,
        ], static fn ($value) => $value !== null);
    }
}
