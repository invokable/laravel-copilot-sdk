<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class NextActionReportedTurn implements Arrayable
{
    public function __construct(
        public int $at,
        public string $userMessage,
        public ?string $assistantResponse = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            at: Arr::integer($data, 'at'),
            userMessage: Arr::string($data, 'userMessage'),
            assistantResponse: $data['assistantResponse'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'at' => $this->at,
            'userMessage' => $this->userMessage,
            'assistantResponse' => $this->assistantResponse,
        ], static fn ($value) => $value !== null);
    }
}
