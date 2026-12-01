<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class BuiltinToolDescriptor implements Arrayable
{
    public function __construct(
        public string $name,
        public ?string $title,
        public string $description,
        public ?BuiltinToolInputSchema $inputSchema,
        public ?string $instructions,
        public ?string $type,
        public ?BuiltinToolFormat $format,
        public bool|BuiltinToolSafeTelemetryFields $safeForTelemetry,
        public bool $isTerminal,
        public bool $hasSummariseIntention,
    ) {}

    public static function fromArray(array $data): self
    {
        $telemetry = $data['safeForTelemetry'];

        return new self(
            name: Arr::string($data, 'name'),
            title: $data['title'] ?? null,
            description: Arr::string($data, 'description'),
            inputSchema: isset($data['inputSchema']) ? BuiltinToolInputSchema::fromArray($data['inputSchema']) : null,
            instructions: $data['instructions'] ?? null,
            type: $data['type'] ?? null,
            format: isset($data['format']) ? BuiltinToolFormat::fromArray($data['format']) : null,
            safeForTelemetry: is_bool($telemetry) ? $telemetry : BuiltinToolSafeTelemetryFields::fromArray((array) $telemetry),
            isTerminal: Arr::boolean($data, 'isTerminal'),
            hasSummariseIntention: Arr::boolean($data, 'hasSummariseIntention'),
        );
    }

    public function toArray(): array
    {
        $telemetry = $this->safeForTelemetry instanceof BuiltinToolSafeTelemetryFields
            ? $this->safeForTelemetry->toArray()
            : $this->safeForTelemetry;

        return [
            'name' => $this->name,
            'title' => $this->title,
            'description' => $this->description,
            'inputSchema' => $this->inputSchema?->toArray(),
            'instructions' => $this->instructions,
            'type' => $this->type,
            'format' => $this->format?->toArray(),
            'safeForTelemetry' => $telemetry === [] ? (object) [] : $telemetry,
            'isTerminal' => $this->isTerminal,
            'hasSummariseIntention' => $this->hasSummariseIntention,
        ];
    }
}
