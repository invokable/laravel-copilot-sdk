<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/** @experimental */
readonly class NextActionPredictionOptions implements Arrayable
{
    public function __construct(
        public ?bool $enabled = null,
        public ?bool $workIq = null,
        public ?bool $answerQuestions = null,
        public ?bool $applySteers = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            enabled: $data['enabled'] ?? null,
            workIq: $data['workIq'] ?? null,
            answerQuestions: $data['answerQuestions'] ?? null,
            applySteers: $data['applySteers'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'enabled' => $this->enabled,
            'workIq' => $this->workIq,
            'answerQuestions' => $this->answerQuestions,
            'applySteers' => $this->applySteers,
        ], static fn ($value) => $value !== null);
    }
}
