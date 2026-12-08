<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class SandboxVerificationCheck implements Arrayable
{
    public function __construct(
        public string $id,
        public bool $passed,
        public ?string $detail = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: Arr::string($data, 'id', ''),
            passed: Arr::boolean($data, 'passed', false),
            detail: isset($data['detail']) ? Arr::string($data, 'detail') : null,
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'passed' => $this->passed,
            'detail' => $this->detail,
        ], fn ($value): bool => $value !== null);
    }
}
