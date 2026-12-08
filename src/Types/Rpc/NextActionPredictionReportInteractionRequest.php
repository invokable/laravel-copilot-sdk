<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Revolution\Copilot\Enums\NextActionInteractionAction;

/** @experimental */
readonly class NextActionPredictionReportInteractionRequest implements Arrayable
{
    public function __construct(
        public string $suggestionId,
        public NextActionInteractionAction|string $action,
        public ?string $requestId = null,
        public ?string $messageId = null,
        public ?string $reason = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $action = Arr::string($data, 'action');

        return new self(
            suggestionId: Arr::string($data, 'suggestionId'),
            action: NextActionInteractionAction::tryFrom($action) ?? $action,
            requestId: $data['requestId'] ?? null,
            messageId: $data['messageId'] ?? null,
            reason: $data['reason'] ?? null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'suggestionId' => $this->suggestionId,
            'action' => $this->action instanceof NextActionInteractionAction ? $this->action->value : $this->action,
            'requestId' => $this->requestId,
            'messageId' => $this->messageId,
            'reason' => $this->reason,
        ], static fn ($value) => $value !== null);
    }
}
