<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class SandboxFixCommand implements Arrayable
{
    /** @param string[] $argv */
    public function __construct(
        public array $argv,
        public bool $lowersSecurity,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            argv: Arr::array($data, 'argv', []),
            lowersSecurity: Arr::boolean($data, 'lowersSecurity', false),
        );
    }

    public function toArray(): array
    {
        return ['argv' => $this->argv, 'lowersSecurity' => $this->lowersSecurity];
    }
}
