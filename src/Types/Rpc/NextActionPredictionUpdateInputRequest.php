<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class NextActionPredictionUpdateInputRequest implements Arrayable
{
    public function __construct(
        public string $inputId,
        public int $version,
        public ?string $requestId = null,
        public ?string $questionId = null,
        public ?string $text = null,
        public ?int $length = null,
        public ?bool $focused = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            inputId: Arr::string($data, 'inputId'),
            version: Arr::integer($data, 'version'),
            requestId: $data['requestId'] ?? null,
            questionId: $data['questionId'] ?? null,
            text: $data['text'] ?? null,
            length: $data['length'] ?? null,
            focused: $data['focused'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'inputId' => $this->inputId,
            'version' => $this->version,
            'requestId' => $this->requestId,
            'questionId' => $this->questionId,
            'text' => $this->text,
            'length' => $this->length,
            'focused' => $this->focused,
        ], static fn ($value) => $value !== null);
    }
}
