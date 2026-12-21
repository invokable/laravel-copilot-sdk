<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Parameters for replacing the session's disabled extension list.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class ExtensionsSetDisabledRequest implements Arrayable
{
    /**
     * @param  list<string>  $ids  Source-qualified extension IDs to disable for this session
     */
    public function __construct(
        public array $ids,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            ids: array_values(Arr::array($data, 'ids')),
        );
    }

    public function toArray(): array
    {
        return [
            'ids' => $this->ids,
        ];
    }
}
