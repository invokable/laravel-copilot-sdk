<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Result of an Auto/Fusion escalation.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SessionEscalateResult implements Arrayable
{
    public function __construct(
        public string $fromModel,
        public EscalationTarget $target,
        public ?string $messageId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            fromModel: Arr::string($data, 'fromModel'),
            target: EscalationTarget::fromArray(Arr::array($data, 'target')),
            messageId: $data['messageId'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'fromModel' => $this->fromModel,
            'target' => $this->target->toArray(),
            'messageId' => $this->messageId,
        ], fn ($value) => $value !== null);
    }
}
