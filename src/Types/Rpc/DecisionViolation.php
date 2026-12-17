<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;

/**
 * One rule or limit a decision request broke.
 *
 * @experimental
 */
readonly class DecisionViolation implements Arrayable
{
    public function __construct(
        public string $path,
        public string $rule,
        public int|float|null $actual = null,
        public int|float|null $limit = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $actual = $data['actual'] ?? null;
        $limit = $data['limit'] ?? null;

        return new self(
            path: $data['path'],
            rule: $data['rule'],
            actual: is_int($actual) || is_float($actual) ? $actual : null,
            limit: is_int($limit) || is_float($limit) ? $limit : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'path' => $this->path,
            'rule' => $this->rule,
            'actual' => $this->actual,
            'limit' => $this->limit,
        ], fn ($value) => $value !== null);
    }
}
