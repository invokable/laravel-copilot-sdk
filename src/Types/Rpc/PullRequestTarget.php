<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class PullRequestTarget implements Arrayable
{
    public function __construct(
        public RepositoryTarget $repository,
        public int $number,
        public ?string $url = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            repository: $data['repository'] instanceof RepositoryTarget ? $data['repository'] : RepositoryTarget::fromArray($data['repository']),
            number: Arr::integer($data, 'number'),
            url: isset($data['url']) ? Arr::string($data, 'url') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'repository' => $this->repository->toArray(),
            'number' => $this->number,
            'url' => $this->url,
        ], fn ($value): bool => $value !== null);
    }
}
