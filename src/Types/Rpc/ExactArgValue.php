<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/**
 * Exact scalar argument value used by a tool_args grant matcher.
 *
 * @experimental This type is part of an experimental API and may change or be removed.
 */
readonly class ExactArgValue implements Arrayable
{
    /**
     * @param  string  $kind  Value type: string, bool, or integer.
     * @param  string|bool|int  $value  Integer values must be within the JavaScript safe-integer range [-(2^53-1), 2^53-1].
     */
    public function __construct(
        public string $kind,
        public string|bool|int $value,
    ) {}

    public static function fromArray(array $data): self
    {
        $kind = Arr::string($data, 'kind');

        $value = match ($kind) {
            'string' => Arr::string($data, 'value'),
            'bool' => Arr::boolean($data, 'value'),
            'integer' => Arr::integer($data, 'value'),
            default => $data['value'] ?? throw new \InvalidArgumentException('Exact argument value is required.'),
        };

        if (! is_string($value) && ! is_bool($value) && ! is_int($value)) {
            throw new \InvalidArgumentException('Exact argument value must be a string, boolean, or integer.');
        }

        return new self(kind: $kind, value: $value);
    }

    public function toArray(): array
    {
        return ['kind' => $this->kind, 'value' => $this->value];
    }
}
