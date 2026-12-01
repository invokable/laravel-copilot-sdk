<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class ToolsGetBuiltinAgentFlagOverridesResult implements Arrayable
{
    public function __construct(public bool $removeTaskSubagent) {}

    public static function fromArray(array $data): self
    {
        return new self(Arr::boolean($data, 'removeTaskSubagent'));
    }

    public function toArray(): array
    {
        return ['removeTaskSubagent' => $this->removeTaskSubagent];
    }
}
