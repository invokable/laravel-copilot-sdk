<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\EventsAgentScope;
use Revolution\Copilot\Enums\EventsBinaryReferences;
use Revolution\Copilot\Enums\EventsReadDirection;

/**
 * Parameters for reading session events from the event log.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class EventLogReadRequest implements Arrayable
{
    /**
     * @param  ?string  $cursor  Opaque cursor returned by a previous read
     * @param  ?int  $max  Maximum number of events to return in this batch
     * @param  ?int  $waitMs  Milliseconds to wait for new events at the tail
     * @param  array<string>|string|null  $types  Either "*" or a non-empty list of event types
     * @param  EventsAgentScope|string|null  $agentScope  Agent-scope filter for returned events
     * @param  array<string>|null  $agentIds  Optional subagent identifiers to include
     * @param  EventsReadDirection|string|null  $direction  Direction to page through persisted history
     * @param  ?bool  $includeEphemeral  Whether to include ephemeral (non-persisted) events in the results
     * @param  EventsBinaryReferences|string|null  $binaryReferences  How binary references are returned
     */
    public function __construct(
        public ?string $cursor = null,
        public ?int $max = null,
        public ?int $waitMs = null,
        public array|string|null $types = null,
        public EventsAgentScope|string|null $agentScope = null,
        public ?bool $includeEphemeral = null,
        public ?array $agentIds = null,
        public EventsReadDirection|string|null $direction = null,
        public EventsBinaryReferences|string|null $binaryReferences = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $agentScope = $data['agentScope'] ?? null;
        if (is_string($agentScope)) {
            $agentScope = EventsAgentScope::tryFrom($agentScope) ?? $agentScope;
        }
        $direction = $data['direction'] ?? null;
        if (is_string($direction)) {
            $direction = EventsReadDirection::tryFrom($direction) ?? $direction;
        }
        $binaryReferences = $data['binaryReferences'] ?? null;
        if (is_string($binaryReferences)) {
            $binaryReferences = EventsBinaryReferences::tryFrom($binaryReferences) ?? $binaryReferences;
        }

        return new self(
            cursor: $data['cursor'] ?? null,
            max: $data['max'] ?? null,
            waitMs: $data['waitMs'] ?? null,
            types: $data['types'] ?? null,
            agentScope: $agentScope,
            includeEphemeral: $data['includeEphemeral'] ?? null,
            agentIds: $data['agentIds'] ?? null,
            direction: $direction,
            binaryReferences: $binaryReferences,
        );
    }

    public function toArray(): array
    {
        $agentScope = $this->agentScope instanceof EventsAgentScope
            ? $this->agentScope->value
            : $this->agentScope;
        $direction = $this->direction instanceof EventsReadDirection
            ? $this->direction->value
            : $this->direction;

        return array_filter([
            'cursor' => $this->cursor,
            'max' => $this->max,
            'waitMs' => $this->waitMs,
            'types' => $this->types,
            'agentScope' => $agentScope,
            'includeEphemeral' => $this->includeEphemeral,
            'agentIds' => $this->agentIds,
            'direction' => $direction,
            'binaryReferences' => $this->binaryReferences instanceof EventsBinaryReferences
                ? $this->binaryReferences->value
                : $this->binaryReferences,
        ], fn ($value): bool => $value !== null);
    }
}
