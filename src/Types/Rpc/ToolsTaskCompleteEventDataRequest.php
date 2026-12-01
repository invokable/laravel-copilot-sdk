<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Java: SessionToolsTaskCompleteEventDataParams.
 *
 * @experimental
 */
readonly class ToolsTaskCompleteEventDataRequest implements Arrayable
{
    public function __construct(
        public mixed $toolArgs,
        public ToolResultExpanded|array $finalResult,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            toolArgs: $data['toolArgs'] ?? null,
            finalResult: ToolResultExpanded::fromArray($data['finalResult']),
        );
    }

    public function toArray(): array
    {
        return [
            'toolArgs' => $this->toolArgs,
            'finalResult' => is_array($this->finalResult) ? ToolResultExpanded::fromArray($this->finalResult)->toArray() : $this->finalResult->toArray(),
        ];
    }
}
