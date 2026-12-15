<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class DelegatedUserMessagesUpdate implements Arrayable
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(
        public int $revision,
        public array $messages,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            revision: Arr::integer($data, 'revision'),
            messages: Arr::array($data, 'messages'),
        );
    }

    public function toArray(): array
    {
        return [
            'revision' => $this->revision,
            'messages' => $this->messages,
        ];
    }
}
