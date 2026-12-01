<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Java: SessionToolsGetBuiltinDescriptorsResult.
 *
 * @experimental
 */
readonly class ToolsGetBuiltinDescriptorsResult implements Arrayable
{
    /** @param  array<int, BuiltinToolDescriptor>  $tools */
    public function __construct(public array $tools) {}

    public static function fromArray(array $data): self
    {
        return new self(array_map(fn (array $tool) => BuiltinToolDescriptor::fromArray($tool), Arr::array($data, 'tools')));
    }

    public function toArray(): array
    {
        return ['tools' => array_map(fn (BuiltinToolDescriptor $tool) => $tool->toArray(), $this->tools)];
    }
}
