<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class BoundTargets implements Arrayable
{
    public function __construct(
        public ?PullRequestTarget $pullRequest = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            pullRequest: isset($data['pullRequest'])
                ? ($data['pullRequest'] instanceof PullRequestTarget ? $data['pullRequest'] : PullRequestTarget::fromArray($data['pullRequest']))
                : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'pullRequest' => $this->pullRequest?->toArray(),
        ], fn ($value): bool => $value !== null);
    }
}
