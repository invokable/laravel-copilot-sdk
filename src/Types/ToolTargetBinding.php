<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Declares the host-bound target on which a tool operates.
 *
 * @experimental
 */
readonly class ToolTargetBinding implements Arrayable
{
    /**
     * @param  string  $target  Bound target type, currently "pullRequest".
     * @param  ToolTargetArguments|array|null  $arguments  Input parameter names that explicitly identify a target.
     */
    public function __construct(
        public string $target,
        public ToolTargetArguments|array|null $arguments = null,
    ) {}

    /**
     * @param  array{target: string, arguments?: ToolTargetArguments|array}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            target: Arr::string($data, 'target'),
            arguments: isset($data['arguments'])
                ? ($data['arguments'] instanceof ToolTargetArguments ? $data['arguments'] : ToolTargetArguments::fromArray($data['arguments']))
                : null,
        );
    }

    /**
     * @return array{target: string, arguments?: array}
     */
    public function toArray(): array
    {
        $array = ['target' => $this->target];

        if ($this->arguments !== null) {
            $array['arguments'] = $this->arguments instanceof ToolTargetArguments
                ? $this->arguments->toArray()
                : $this->arguments;
        }

        return $array;
    }
}
