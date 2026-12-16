<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Full replacement snapshot of a session's ephemeral typed authority grants.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class AuthorityGrantsUpdate implements Arrayable
{
    /**
     * @param  list<AuthorityGrant>  $grants  At most 64 grants and 16 KiB serialized; an empty list clears all active grants.
     * @param  int  $revision  Host-issued strictly increasing revision in the range 1..2^53-1.
     */
    public function __construct(
        public int $revision,
        public array $grants,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            revision: Arr::integer($data, 'revision'),
            grants: array_map(
                static fn ($grant) => $grant instanceof AuthorityGrant ? $grant : AuthorityGrant::fromArray($grant),
                Arr::array($data, 'grants'),
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'revision' => $this->revision,
            'grants' => array_map(static fn (AuthorityGrant $grant): array => $grant->toArray(), $this->grants),
        ];
    }
}
