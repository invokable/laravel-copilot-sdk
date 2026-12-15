<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class BoundTargetsUpdate implements Arrayable
{
    public function __construct(
        public ?BoundTargets $targets,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            targets: isset($data['targets'])
                ? ($data['targets'] instanceof BoundTargets ? $data['targets'] : BoundTargets::fromArray($data['targets']))
                : null,
        );
    }

    public function toArray(): array
    {
        return ['targets' => $this->targets?->toArray()];
    }
}
