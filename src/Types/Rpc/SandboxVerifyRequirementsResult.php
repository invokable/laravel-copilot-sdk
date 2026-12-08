<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class SandboxVerifyRequirementsResult implements Arrayable
{
    /** @param SandboxVerificationCheck[] $checks */
    public function __construct(
        public bool $passed,
        public bool $restartRequired,
        public array $checks,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            passed: Arr::boolean($data, 'passed', false),
            restartRequired: Arr::boolean($data, 'restartRequired', false),
            checks: array_map(
                fn (array $check): SandboxVerificationCheck => SandboxVerificationCheck::fromArray($check),
                Arr::array($data, 'checks', []),
            ),
        );
    }

    public function toArray(): array
    {
        return [
            'passed' => $this->passed,
            'restartRequired' => $this->restartRequired,
            'checks' => array_map(fn (SandboxVerificationCheck $check): array => $check->toArray(), $this->checks),
        ];
    }
}
