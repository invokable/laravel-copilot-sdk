<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Lifetime, turn, steering, and use-cap caveats enforced by the runtime.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class GrantCaveats implements Arrayable
{
    /**
     * @param  string  $expiresAt  Required RFC 3339 timestamp strictly in the future and at most 24 hours after configuration.
     * @param  string|null  $turnId  Optional client turn identifier; grants configured before send latch to that turn and expire on turn exit.
     * @param  bool|null  $invalidateOnSteering  Invalidates on user steering; enforced for allow grants and defaults false for attest grants.
     * @param  int|null  $maxUses  Optional atomic maximum use count of at least one.
     */
    public function __construct(
        public string $expiresAt,
        public ?string $turnId = null,
        public ?bool $invalidateOnSteering = null,
        public ?int $maxUses = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            expiresAt: Arr::string($data, 'expiresAt'),
            turnId: isset($data['turnId']) ? Arr::string($data, 'turnId') : null,
            invalidateOnSteering: isset($data['invalidateOnSteering']) ? Arr::boolean($data, 'invalidateOnSteering') : null,
            maxUses: isset($data['maxUses']) ? Arr::integer($data, 'maxUses') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'expiresAt' => $this->expiresAt,
            'turnId' => $this->turnId,
            'invalidateOnSteering' => $this->invalidateOnSteering,
            'maxUses' => $this->maxUses,
        ], static fn ($value): bool => $value !== null);
    }
}
