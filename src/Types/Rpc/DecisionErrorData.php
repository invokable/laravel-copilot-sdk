<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Revolution\Copilot\Enums\DecisionErrorKind;

/**
 * Data included in a JSON-RPC error returned by a decision method.
 *
 * @experimental
 */
readonly class DecisionErrorData implements Arrayable
{
    /**
     * @param  array<int, DecisionViolation>|null  $violations
     */
    public function __construct(
        public DecisionErrorKind|string $kind,
        public ?int $statusCode = null,
        public ?int $retryAfterMs = null,
        public ?array $violations = null,
    ) {}

    public static function fromArray(array $data): self
    {
        $kind = $data['kind'];
        $violations = $data['violations'] ?? null;

        return new self(
            kind: is_string($kind) ? (DecisionErrorKind::tryFrom($kind) ?? $kind) : $kind,
            statusCode: is_int($data['statusCode'] ?? null) ? $data['statusCode'] : null,
            retryAfterMs: is_int($data['retryAfterMs'] ?? null) ? $data['retryAfterMs'] : null,
            violations: is_array($violations)
                ? array_values(array_filter(array_map(
                    static fn ($violation) => is_array($violation)
                        && is_string($violation['path'] ?? null)
                        && is_string($violation['rule'] ?? null)
                            ? DecisionViolation::fromArray($violation)
                            : null,
                    $violations,
                )))
                : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'kind' => $this->kind instanceof DecisionErrorKind ? $this->kind->value : $this->kind,
            'statusCode' => $this->statusCode,
            'retryAfterMs' => $this->retryAfterMs,
            'violations' => $this->violations === null
                ? null
                : array_map(
                    static fn (DecisionViolation $violation) => $violation->toArray(),
                    $this->violations,
                ),
        ], fn ($value) => $value !== null);
    }
}
