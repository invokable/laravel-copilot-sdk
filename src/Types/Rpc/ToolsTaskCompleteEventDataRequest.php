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
            finalResult: self::expandedResultFromArray($data['finalResult']),
        );
    }

    public function toArray(): array
    {
        $finalResult = is_array($this->finalResult) ? self::expandedResultFromArray($this->finalResult)->toArray() : $this->finalResult->toArray();
        if (isset($finalResult['mcpMeta']) && array_is_list($finalResult['mcpMeta'])) {
            $finalResult['mcpMeta'] = (object) $finalResult['mcpMeta'];
        }

        return [
            'toolArgs' => $this->toolArgs,
            'finalResult' => $finalResult,
        ];
    }

    private static function expandedResultFromArray(array $result): ToolResultExpanded
    {
        if (($result['mcpMeta'] ?? null) instanceof \stdClass) {
            $result['mcpMeta'] = (array) $result['mcpMeta'];
        }

        return ToolResultExpanded::fromArray($result);
    }
}
