<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class AuthenticatedAuthorityUpdate implements Arrayable
{
    public function __construct(
        public int $revision,
        public string $source,
        public ?AuthenticatedAuthorityGrant $grant,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            revision: Arr::integer($data, 'revision'),
            source: Arr::string($data, 'source'),
            grant: isset($data['grant'])
                ? ($data['grant'] instanceof AuthenticatedAuthorityGrant ? $data['grant'] : AuthenticatedAuthorityGrant::fromArray($data['grant']))
                : null,
        );
    }

    public function toArray(): array
    {
        return ['revision' => $this->revision, 'source' => $this->source, 'grant' => $this->grant?->toArray()];
    }
}
