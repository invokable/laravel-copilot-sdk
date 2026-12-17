<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Guidance for an Auto/Fusion escalation handoff.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class SessionEscalateRequest implements Arrayable
{
    public function __construct(
        public ?string $userMessage = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(userMessage: $data['userMessage'] ?? null);
    }

    public function toArray(): array
    {
        return $this->userMessage === null ? [] : ['userMessage' => $this->userMessage];
    }
}
