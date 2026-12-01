<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class ToolsShellDescriptorConfig implements Arrayable
{
    /** @param  array<int, string>  $descriptionLines */
    public function __construct(
        public string $shellType,
        public string $displayName,
        public string $shellToolName,
        public string $readShellToolName,
        public string $stopShellToolName,
        public string $listShellsToolName,
        public array $descriptionLines,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            shellType: Arr::string($data, 'shellType'),
            displayName: Arr::string($data, 'displayName'),
            shellToolName: Arr::string($data, 'shellToolName'),
            readShellToolName: Arr::string($data, 'readShellToolName'),
            stopShellToolName: Arr::string($data, 'stopShellToolName'),
            listShellsToolName: Arr::string($data, 'listShellsToolName'),
            descriptionLines: Arr::array($data, 'descriptionLines'),
        );
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
